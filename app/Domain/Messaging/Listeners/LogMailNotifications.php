<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Listeners;

use App\Domain\Messaging\Models\MessageLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Records every customer email about a booking or quotation in the message log (SMS are
 * logged by the SMS channel), so staff can see on the booking what was sent and when.
 * Staff alerts have no subject record and are not logged.
 */
final class LogMailNotifications
{
    public function sent(NotificationSent $event): void
    {
        $this->log($event->notifiable, $event->notification, $event->channel, 'sent');
    }

    public function failed(NotificationFailed $event): void
    {
        $error = $event->data['exception'] ?? null;
        $this->log($event->notifiable, $event->notification, $event->channel, 'failed', $error instanceof \Throwable ? $error->getMessage() : null);
    }

    private function log(object $notifiable, Notification $notification, string $channel, string $status, ?string $error = null): void
    {
        if ($channel !== 'mail') {
            return;
        }

        $subject = match (true) {
            property_exists($notification, 'subject') && $notification->subject instanceof Model => $notification->subject,
            property_exists($notification, 'quotation') && $notification->quotation instanceof Model => $notification->quotation,
            default => null,
        };
        if ($subject === null) {
            return;
        }

        $to = method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('mail', $notification) : null;
        $recipient = is_array($to) ? implode(', ', array_map(static fn ($k, $v): string => is_string($k) ? $k : (string) $v, array_keys($to), $to)) : (string) $to;

        $title = property_exists($notification, 'title') ? $notification->title : null;

        MessageLog::query()->create([
            'template_key' => property_exists($notification, 'templateKey') ? (string) $notification->templateKey : Str::snake(str_replace('Notification', '', class_basename($notification))),
            'channel' => 'mail',
            'recipient' => mb_substr($recipient, 0, 250),
            'title' => $title !== null ? mb_substr($title, 0, 250) : null,
            'document' => property_exists($notification, 'document') ? $notification->document : null,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'status' => $status,
            'error' => $error !== null ? mb_substr($error, 0, 250) : null,
        ]);
    }
}
