<?php

declare(strict_types=1);

namespace App\Domain\Documents\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Documents\Support\BookingLines;
use App\Domain\Documents\Support\DocumentPdf;
use App\Settings\BusinessSettings;
use Brick\Money\Money;
use DomainException;
use Elegantly\Invoices\Enums\InvoiceState;
use Elegantly\Invoices\Enums\InvoiceType;
use Elegantly\Invoices\Models\Invoice;
use Elegantly\Invoices\Models\InvoiceItem;
use Elegantly\Invoices\Support\Party;
use Illuminate\Support\Facades\DB;

/**
 * Records the customer's receipt for a paid booking as a numbered invoice (RC-YYMM-0001),
 * so we keep exactly what was sent. A return trip shares one receipt with its outward
 * booking. Safe to call again: the existing receipt is returned.
 */
final readonly class IssueReceipt
{
    public function __construct(
        private BusinessSettings $business,
        private DocumentPdf $pdf,
    ) {}

    public function handle(Booking $booking): Invoice
    {
        if ($booking->isReturnLeg()) {
            $booking->loadMissing('outward');
            $booking = $booking->outward ?? $booking;
        }

        if ($booking->paid_pence <= 0) {
            throw new DomainException('Nothing has been paid on this booking yet, so there is no receipt to send.');
        }

        return DB::transaction(function () use ($booking): Invoice {
            Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

            $existing = self::latestFor($booking);
            if ($existing !== null) {
                return $existing;
            }

            $booking->loadMissing(['customer', 'returnLeg']);
            $taxIncluded = (bool) ($booking->quote_snapshot['tax_included'] ?? $this->business->prices_include_vat);

            $invoice = new Invoice([
                'type' => InvoiceType::Invoice->value,
                'state' => InvoiceState::Paid->value,
                'state_set_at' => now(),
                'currency' => 'GBP',
                'description' => "Booking {$booking->reference}",
                'seller_information' => new Party(
                    company: $this->business->legal_name ?: $this->business->name,
                    email: $this->business->email,
                    phone: $this->business->phone,
                ),
                'buyer_information' => $this->pdf->customerParty($booking),
                'metadata' => ['booking_reference' => $booking->reference, 'tax_included' => $taxIncluded],
            ]);
            $invoice->invoiceable()->associate($booking);
            $invoice->buyer()->associate($booking->customer);

            $invoice->setItems(array_map(static fn (array $line): InvoiceItem => new InvoiceItem([
                'label' => $line['label'],
                'currency' => 'GBP',
                'quantity' => 1,
                'unit_price' => Money::ofMinor($line['amount_pence'], 'GBP'),
            ]), BookingLines::for($booking)));

            // The booking's own figures are the record of what was charged.
            $invoice->total_amount = Money::ofMinor($booking->total_pence, 'GBP');
            $invoice->tax_amount = Money::ofMinor($booking->tax_pence, 'GBP');
            $invoice->subtotal_amount = Money::ofMinor($booking->total_pence - $booking->tax_pence, 'GBP');
            $invoice->discount_amount = Money::zero('GBP');

            return $invoice->denormalize()->saveWithItems();
        });
    }

    public static function latestFor(Booking $booking): ?Invoice
    {
        return Invoice::query()
            ->where('invoiceable_type', $booking->getMorphClass())
            ->where('invoiceable_id', $booking->id)
            ->where('type', InvoiceType::Invoice->value)
            ->latest('id')
            ->first();
    }
}
