<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Push;

/** Sends one push notification to a single FCM device token. */
interface PushSender
{
    /**
     * @param  string  $token  FCM registration token
     * @return string the provider's message ID
     *
     * @throws PushFailed
     */
    public function send(string $token, PushMessage $message): string;
}
