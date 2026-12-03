<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Channels;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Messaging\Models\DeviceToken;
use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Messaging\Push\PushFailed;
use App\Domain\Messaging\Push\PushManager;
use App\Domain\Messaging\Push\PushMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

/**
 * Notification channel "push": sends through FCM to every device token registered
 * by the notifiable user and records the outcome in the message log. Notifications
 * implement toPush() returning a PushMessage.
 */
final readonly class PushChannel
{
    public function __construct(private PushManager $push) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toPush')) {
            return;
        }

        $userId = match (true) {
            $notifiable instanceof User => $notifiable->getKey(),
            $notifiable instanceof Customer, $notifiable instanceof Driver => $notifiable->user_id,
            default => null,
        };
        if ($userId === null) {
            return;
        }

        $tokens = DeviceToken::query()->where('user_id', $userId)->get();
        if ($tokens->isEmpty()) {
            return;
        }

        /** @var PushMessage $message */
        $message = $notification->toPush($notifiable);
        $key = property_exists($notification, 'templateKey') ? (string) $notification->templateKey : class_basename($notification);
        $subject = property_exists($notification, 'subject') && $notification->subject instanceof Model ? $notification->subject : null;

        foreach ($tokens as $deviceToken) {
            try {
                $reference = $this->push->send($deviceToken->token, $message);
                $this->log($key, "push:{$deviceToken->platform}:{$deviceToken->id}", $subject, 'sent', $reference);
            } catch (PushFailed $e) {
                $this->log($key, "push:{$deviceToken->platform}:{$deviceToken->id}", $subject, 'failed', null, $e->getMessage());

                // If the token is unregistered, remove it so we stop trying.
                if (str_contains($e->getMessage(), 'unregistered') || str_contains($e->getMessage(), 'UNREGISTERED')) {
                    $deviceToken->delete();
                }
            }
        }
    }

    private function log(string $key, string $to, ?Model $subject, string $status, ?string $reference, ?string $error = null): void
    {
        MessageLog::query()->create([
            'template_key' => $key,
            'channel' => 'push',
            'recipient' => $to,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'status' => $status,
            'provider_reference' => $reference,
            'error' => $error ? mb_substr($error, 0, 250) : null,
        ]);
    }
}
