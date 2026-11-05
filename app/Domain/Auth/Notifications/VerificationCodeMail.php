<?php

declare(strict_types=1);

namespace App\Domain\Auth\Notifications;

use App\Domain\Auth\Enums\VerificationPurpose;
use App\Settings\BusinessSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email with a one-time code. Sent straight away (not queued) so the person isn't left
 * waiting on the screen; if the provider fails they see an error and can try again.
 */
final class VerificationCodeMail extends Notification
{
    public function __construct(private readonly string $code, private readonly VerificationPurpose $purpose, private readonly int $minutes) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = app(BusinessSettings::class)->name;

        return (new MailMessage)
            ->subject($this->purpose === VerificationPurpose::Reset ? "Your {$name} password reset code" : "Your {$name} verification code: {$this->code}")
            ->greeting('Hello')
            ->line($this->purpose === VerificationPurpose::Reset ? 'Use this code to choose a new password:' : 'Use this code to confirm your email address:')
            ->line("**{$this->code}**")
            ->line("It works for {$this->minutes} minutes. If you didn't ask for it, you can ignore this email.");
    }
}
