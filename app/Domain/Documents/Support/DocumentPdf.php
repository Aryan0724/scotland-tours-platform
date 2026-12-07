<?php

declare(strict_types=1);

namespace App\Domain\Documents\Support;

use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Pricing\Engine\Money;
use App\Settings\BusinessSettings;
use App\Settings\DocumentSettings;
use Brick\Money\Money as BrickMoney;
use Elegantly\Invoices\Collections\PdfInvoiceItemCollection;
use Elegantly\Invoices\Enums\InvoiceState;
use Elegantly\Invoices\Enums\InvoiceType;
use Elegantly\Invoices\Models\Invoice;
use Elegantly\Invoices\Pdf\PdfInvoice;
use Elegantly\Invoices\Pdf\PdfInvoiceItem;
use Elegantly\Invoices\Support\Party;
use Illuminate\Mail\Attachment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the PDFs we send to customers with elegantly/laravel-invoices: the stored receipt
 * (an Invoice record), and the booking confirmation and quotation, which are rendered on
 * demand from the booking or quotation. One fixed layout (vendor/invoices/scotland); the
 * branding and wording come from Settings › Documents.
 */
final readonly class DocumentPdf
{
    public function __construct(
        private BusinessSettings $business,
        private DocumentSettings $documents,
    ) {}

    public function receipt(Invoice $invoice): PdfInvoice
    {
        $invoice->loadMissing('items');
        /** @var Booking|null $booking */
        $booking = $invoice->invoiceable instanceof Booking ? $invoice->invoiceable : null;
        $booking?->loadMissing(['customer', 'vehicleType', 'returnLeg', 'payments']);

        $pdf = $invoice->toPdfInvoice();
        $pdf->templateData = $this->base('Receipt', $invoice->serial_number, $invoice->created_at) + [
            'stamp' => $invoice->state === InvoiceState::Refunded->value ? 'Refunded' : 'Paid',
            'meta' => array_filter([
                'Receipt number' => $invoice->serial_number,
                'Date' => $this->date($invoice->created_at),
                'Booking' => $booking?->reference,
            ]),
            'intro' => $this->documents->receipt_intro,
            'footer' => $this->documents->receipt_footer,
            'trips' => $booking ? $this->trips($booking) : [],
            'totals' => [
                ...$this->totals(
                    (int) $invoice->total_amount?->getMinorAmount()->toInt(),
                    (int) $invoice->tax_amount?->getMinorAmount()->toInt(),
                    (bool) ($invoice->metadata['tax_included'] ?? $this->business->prices_include_vat),
                ),
                ...$this->balance($booking),
            ],
            'payments' => $booking ? $this->payments($booking) : [],
        ];

        return $pdf;
    }

    public function confirmation(Booking $booking): PdfInvoice
    {
        $booking->loadMissing(['customer', 'vehicleType', 'returnLeg', 'payments']);

        $pdf = new PdfInvoice(
            type: InvoiceType::Proforma,
            state: InvoiceState::Pending,
            serial_number: $booking->reference,
            created_at: Carbon::now(),
            buyer: $this->customerParty($booking),
            seller: $this->seller(),
            items: new PdfInvoiceItemCollection($this->items(BookingLines::for($booking))),
        );

        $pdf->templateData = $this->base('Booking confirmation', $booking->reference, Carbon::now()) + [
            'stamp' => $booking->status->getLabel(),
            'meta' => [
                'Booking reference' => $booking->reference,
                'Booked on' => $this->date($booking->created_at),
                'Payment' => $booking->payment_method?->getLabel() ?? 'Pending',
            ],
            'intro' => $this->documents->confirmation_intro,
            'footer' => $this->documents->confirmation_footer,
            'trips' => $this->trips($booking),
            'totals' => [
                ...$this->totals($booking->total_pence, $booking->tax_pence, (bool) ($booking->quote_snapshot['tax_included'] ?? $this->business->prices_include_vat)),
                ...$this->balance($booking),
            ],
            'payments' => $this->payments($booking),
        ];

        return $pdf;
    }

    public function quotation(Quotation $quotation): PdfInvoice
    {
        $quotation->loadMissing('lead');
        $lead = $quotation->lead;

        $lines = array_map(static fn (array $item): array => [
            'label' => (string) $item['label'],
            'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
            'unit_pence' => (int) $item['unit_pence'],
            'description' => $item['description'] ?? null,
        ], $quotation->items ?? []);

        $pdf = new PdfInvoice(
            type: InvoiceType::Quote,
            state: InvoiceState::Pending,
            serial_number: $quotation->number,
            created_at: $quotation->sent_at ?? $quotation->created_at ?? Carbon::now(),
            due_at: $quotation->valid_until,
            buyer: new Party(company: $lead->company, name: $lead->name, email: $lead->email, phone: $lead->phone),
            seller: $this->seller(),
            items: new PdfInvoiceItemCollection(array_map(fn (array $l): PdfInvoiceItem => new PdfInvoiceItem(
                label: $l['label'],
                unit_price: $this->money($l['unit_pence']),
                price: $this->money($l['unit_pence'] * $l['quantity']),
                quantity: $l['quantity'],
                description: $l['description'],
            ), $lines)),
        );

        $vatNote = $this->business->vat_registered
            ? ($this->business->prices_include_vat ? 'Prices include VAT.' : 'VAT is added at the current rate.')
            : null;

        $pdf->templateData = $this->base('Quotation', $quotation->number, $quotation->sent_at ?? $quotation->created_at ?? Carbon::now()) + [
            'stamp' => null,
            'meta' => array_filter([
                'Quotation number' => $quotation->number,
                'Date' => $this->date($quotation->sent_at ?? $quotation->created_at ?? Carbon::now()),
                'Valid until' => $quotation->valid_until ? $this->date($quotation->valid_until) : null,
            ]),
            'intro' => $this->documents->quotation_intro,
            'footer' => $this->documents->quotation_footer,
            'terms' => trim(implode("\n\n", array_filter([$quotation->terms, $this->documents->quotation_terms, $vatNote]))),
            'payment_details' => $this->documents->payment_details,
            'trips' => [],
            'totals' => [['label' => 'Total', 'amount' => Money::pence($quotation->total_pence)->format(), 'strong' => true]],
            'payments' => [],
        ];

        return $pdf;
    }

    /** Raw PDF bytes. */
    public function render(PdfInvoice $pdf): string
    {
        return (string) $pdf->getPdfOutput();
    }

    public function attachment(PdfInvoice $pdf, string $filename): Attachment
    {
        return $pdf->toMailAttachment($filename);
    }

    /** @return array<string, mixed> */
    private function base(string $title, string $number, \DateTimeInterface $date): array
    {
        $b = $this->business;

        return [
            'title' => $title,
            'number' => $number,
            'date' => $this->date($date),
            'accent' => preg_match('/^#[0-9a-fA-F]{6}$/', $this->documents->accent_colour) ? $this->documents->accent_colour : '#1F4E46',
            'logo' => $this->logo(),
            'business' => [
                'name' => $b->name,
                'legal_name' => $b->legal_name,
                'address' => array_values(array_filter(array_map('trim', preg_split('/\R|,/', $b->address) ?: []))),
                'phone' => $b->phone,
                'email' => $b->email,
                'website' => $b->website_url,
                'vat_number' => $b->vat_registered ? $b->vat_number : null,
                'licence' => $b->phv_operator_licence ? trim("PHV operator licence {$b->phv_operator_licence}".($b->licensing_authority ? ", {$b->licensing_authority}" : '')) : null,
            ],
            'terms' => null,
            'payment_details' => null,
        ];
    }

    private function seller(): Party
    {
        return new Party(company: $this->business->legal_name ?: $this->business->name, email: $this->business->email, phone: $this->business->phone);
    }

    public function customerParty(Booking $booking): Party
    {
        $c = $booking->customer;

        return new Party(company: $c->company, name: $c->name, email: $c->email, phone: $c->phone);
    }

    /**
     * @param  list<array{label: string, amount_pence: int}>  $lines
     * @return list<PdfInvoiceItem>
     */
    private function items(array $lines): array
    {
        return array_map(fn (array $l): PdfInvoiceItem => new PdfInvoiceItem(
            label: $l['label'],
            unit_price: $this->money($l['amount_pence']),
            price: $this->money($l['amount_pence']),
        ), $lines);
    }

    /** @return list<array{label: string, amount: string, strong: bool}> */
    private function totals(int $total, int $tax, bool $taxIncluded): array
    {
        if ($tax <= 0) {
            return [['label' => 'Total', 'amount' => Money::pence($total)->format(), 'strong' => true]];
        }

        $rate = rtrim(rtrim(number_format($this->business->vat_rate_bps / 100, 2), '0'), '.');

        return $taxIncluded
            ? [
                ['label' => 'Total', 'amount' => Money::pence($total)->format(), 'strong' => true],
                ['label' => "Includes VAT at {$rate}%", 'amount' => Money::pence($tax)->format(), 'strong' => false],
            ]
            : [
                ['label' => 'Subtotal', 'amount' => Money::pence($total - $tax)->format(), 'strong' => false],
                ['label' => "VAT at {$rate}%", 'amount' => Money::pence($tax)->format(), 'strong' => false],
                ['label' => 'Total', 'amount' => Money::pence($total)->format(), 'strong' => true],
            ];
    }

    /** @return list<array{label: string, amount: string, strong: bool}> */
    private function balance(?Booking $booking): array
    {
        if ($booking === null) {
            return [];
        }

        $paid = max(0, $booking->paid_pence - $booking->refunded_pence);
        $rows = [['label' => 'Paid', 'amount' => Money::pence($paid)->format(), 'strong' => false]];
        if ($booking->refunded_pence > 0) {
            $rows[] = ['label' => 'Refunded', 'amount' => Money::pence($booking->refunded_pence)->format(), 'strong' => false];
        }
        if ($booking->total_pence - $paid > 0 && $booking->refunded_pence === 0) {
            $rows[] = ['label' => 'Balance due', 'amount' => Money::pence($booking->total_pence - $paid)->format(), 'strong' => true];
        }

        return $rows;
    }

    /** @return list<array{heading: string, rows: array<string, string>}> */
    private function trips(Booking $booking): array
    {
        $trips = [$this->trip($booking, $booking->returnLeg ? 'Outward' : 'Trip')];
        if ($booking->returnLeg !== null) {
            $trips[] = $this->trip($booking->returnLeg, 'Return');
        }

        return $trips;
    }

    /** @return array{heading: string, rows: array<string, string>} */
    private function trip(Booking $b, string $heading): array
    {
        $b->loadMissing('vehicleType');
        $at = $b->pickup_at->timezone(config('app.timezone'));

        return [
            'heading' => $heading.' · '.$b->reference,
            'rows' => array_filter([
                'Pick-up' => $at->format('l j F Y, H:i'),
                'From' => $b->pickup_address,
                'To' => $b->dropoff_address ?: ($b->hours ? "By the hour ({$b->hours} hours)" : null),
                'Car' => $b->vehicleType?->name,
                'Passengers' => (string) $b->passengers,
                'Flight' => $b->flight_number,
                'Lead passenger' => $b->lead_passenger_name,
            ], static fn ($v): bool => filled($v)),
        ];
    }

    /** @return list<array{date: string, method: string, amount: string}> */
    private function payments(Booking $booking): array
    {
        return $booking->payments
            ->filter(fn (Payment $p): bool => $p->status === PaymentRecordStatus::Succeeded)
            ->sortBy('created_at')
            ->map(fn (Payment $p): array => [
                'date' => $this->date($p->created_at),
                'method' => match (true) {
                    $p->kind === PaymentKind::Refund => 'Refund',
                    $p->method === 'driver_collected' => 'Paid to your driver',
                    $p->method === 'payment_link' => 'Online payment link',
                    $p->method === 'card' => 'Card',
                    default => ucfirst(str_replace('_', ' ', (string) $p->method)),
                },
                'amount' => ($p->kind === PaymentKind::Refund ? '-' : '').Money::pence($p->amount_pence)->format(),
            ])
            ->values()
            ->all();
    }

    private function money(int $pence): BrickMoney
    {
        return BrickMoney::ofMinor($pence, 'GBP');
    }

    private function date(?\DateTimeInterface $date): string
    {
        return $date === null ? '' : Carbon::instance($date)->timezone(config('app.timezone'))->format('j F Y');
    }

    private function logo(): ?string
    {
        $path = filled($this->documents->logo_path)
            ? $this->documents->logo_path
            : $this->business->logo_path;

        if (blank($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer((string) $bytes) ?: '';
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/gif'], true)) {
            return null;
        }

        return "data:{$mime};base64,".base64_encode((string) $bytes);
    }
}
