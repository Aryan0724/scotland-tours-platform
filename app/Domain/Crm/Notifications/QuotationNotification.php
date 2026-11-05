<?php

declare(strict_types=1);

namespace App\Domain\Crm\Notifications;

use App\Domain\Crm\Models\Quotation;
use App\Domain\Pricing\Engine\Money;
use App\Settings\BusinessSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The quotation email: one line per item, the total, validity and terms. */
final class QuotationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Quotation $quotation) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $business = app(BusinessSettings::class);
        $q = $this->quotation;

        $mail = (new MailMessage)
            ->subject("Your quotation {$q->number} from {$business->name}")
            ->greeting('Hello '.$q->lead->name)
            ->line('Thank you for your enquiry. Here is your quotation:');

        foreach ($q->items as $item) {
            $qty = (int) ($item['quantity'] ?? 1);
            $mail->line(sprintf('%s%s: %s', $qty > 1 ? "{$qty} × " : '', $item['label'], Money::pence($qty * (int) $item['unit_pence'])->format()));
        }

        $mail->line('**Total: '.Money::pence($q->total_pence)->format().'**')
            ->line('This quotation is valid until '.$q->valid_until->format('j F Y').'.');

        if (filled($q->terms)) {
            $mail->line($q->terms);
        }

        return $mail
            ->line('To book, simply reply to this email or call us on '.$business->phone.'.')
            ->salutation("Kind regards,\n{$business->name}");
    }
}
