<?php

declare(strict_types=1);

namespace App\Domain\Partner\Notifications;

use App\Domain\Partner\Models\PartnerStatement;
use App\Domain\Partner\Support\StatementPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Emails the approved statement to the partner with the PDF attached. */
final class PartnerStatementReady extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly PartnerStatement $statement) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $pdf = app(StatementPdf::class);
        $period = $this->statement->period_start->format('F Y');

        return (new MailMessage)
            ->subject("Your statement for {$period}")
            ->greeting('Hello '.($this->statement->partner->contact_name ?: $this->statement->partner->company_name))
            ->line("Your statement for {$period} is attached: {$this->statement->bookings_count} trips.")
            ->line('If anything looks wrong, reply to this email and we will look into it.')
            ->attachData($pdf->render($this->statement), $pdf->filename($this->statement), ['mime' => 'application/pdf']);
    }
}
