<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Messaging\Sms\SmsFailed;
use App\Domain\Messaging\Sms\SmsManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

/**
 * Notification channel "sms": sends through whichever provider is configured in the admin
 * panel and records the outcome in the message log. Notifications implement toSms().
 */
final readonly class SmsChannel
{
    public function __construct(private SmsManager $sms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $to = $notifiable->routeNotificationFor('sms', $notification);
        if (blank($to) || ! method_exists($notification, 'toSms')) {
            return;
        }

        $message = (string) $notification->toSms($notifiable);
        $key = property_exists($notification, 'templateKey') ? (string) $notification->templateKey : class_basename($notification);
        $subject = property_exists($notification, 'subject') && $notification->subject instanceof Model ? $notification->subject : null;

        try {
            $reference = $this->sms->send((string) $to, $message);
            $this->log($key, SmsManager::normalise((string) $to), $subject, 'sent', $reference);
        } catch (SmsFailed $e) {
            $this->log($key, (string) $to, $subject, 'failed', null, $e->getMessage());

            throw $e; // let the queue retry
        }
    }

    private function log(string $key, string $to, ?Model $subject, string $status, ?string $reference, ?string $error = null): void
    {
        MessageLog::query()->create([
            'template_key' => $key,
            'channel' => 'sms',
            'recipient' => $to,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'status' => $status,
            'provider_reference' => $reference,
            'error' => $error ? mb_substr($error, 0, 250) : null,
        ]);
    }
}
