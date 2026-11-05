<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Sms;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Writes messages to the log instead of sending them. For development and testing. */
final class LogSms implements SmsSender
{
    /** @var list<array{to: string, message: string}> */
    public array $sent = [];

    public function send(string $to, string $message): string
    {
        $this->sent[] = ['to' => $to, 'message' => $message];
        Log::info('SMS (not sent: log provider)', ['to' => $to, 'message' => $message]);

        return 'log-'.Str::random(10);
    }
}
