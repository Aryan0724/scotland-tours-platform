<?php

declare(strict_types=1);

namespace App\Domain\Documents\Support;

use App\Domain\Booking\Models\Booking;
use App\Domain\Documents\Actions\IssueReceipt;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Attachment;

/**
 * Which PDF goes with which automatic email: the booking confirmation with
 * "booking_confirmed" and the receipt with "payment_receipt". Resending the email from
 * the booking page sends the same PDF again.
 */
final readonly class DocumentAttachments
{
    public function __construct(
        private DocumentPdf $pdf,
        private IssueReceipt $issueReceipt,
    ) {}

    /** @return array{attachment: Attachment, number: string, note: string}|null */
    public function for(string $templateKey, ?Model $subject): ?array
    {
        if (! $subject instanceof Booking) {
            return null;
        }

        return match ($templateKey) {
            'booking_confirmed' => [
                'attachment' => $this->pdf->attachment($this->pdf->confirmation($subject), "Booking {$subject->reference}.pdf"),
                'number' => $subject->reference,
                'note' => 'Your booking confirmation is attached as a PDF.',
            ],
            'payment_receipt' => $this->receipt($subject),
            default => null,
        };
    }

    /** @return array{attachment: Attachment, number: string, note: string}|null */
    private function receipt(Booking $booking): ?array
    {
        try {
            $invoice = $this->issueReceipt->handle($booking);
        } catch (DomainException) {
            return null;
        }

        return [
            'attachment' => $this->pdf->attachment($this->pdf->receipt($invoice), "Receipt {$invoice->serial_number}.pdf"),
            'number' => $invoice->serial_number,
            'note' => 'Your receipt is attached as a PDF.',
        ];
    }
}
