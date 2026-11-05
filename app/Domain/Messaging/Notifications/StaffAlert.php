<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Notifications;

use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Internal alerts for staff: new booking, new lead, job without a driver, expiring document.
 * Shown in the admin panel's notification bell and, for staff who opt in, by email.
 */
final class StaffAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $url = null,
        public readonly string $level = 'info', // info | warning | danger | success
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail']; // an alert address from Settings
        }

        return ($notifiable->receives_alerts ?? false) ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $notification = FilamentNotification::make()
            ->title($this->title)
            ->body($this->body)
            ->status($this->level);

        if ($this->url !== null) {
            $notification->actions([
                Action::make('open')->label('Open')->url($this->url)->markAsRead(),
            ]);
        }

        return $notification->getDatabaseMessage();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())->subject($this->title)->line($this->body);

        return $this->url ? $mail->action('Open in the admin panel', $this->url) : $mail;
    }
}
