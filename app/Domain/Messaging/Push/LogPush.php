<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Push;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Logs push notifications instead of sending them. Used when no FCM credentials are configured. */
final class LogPush implements PushSender
{
    public function send(string $token, PushMessage $message): string
    {
        Log::info('Push notification (log)', [
            'token' => mb_substr($token, 0, 20).'…',
            'title' => $message->title,
            'body' => $message->body,
            'data' => $message->data,
        ]);

        return 'log-'.Str::random(12);
    }
}
