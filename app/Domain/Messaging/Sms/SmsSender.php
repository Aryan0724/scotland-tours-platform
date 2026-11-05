<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Sms;

/** Sends one text message. Implementations call a provider's HTTP API. */
interface SmsSender
{
    /**
     * @param  string  $to  E.164 number, e.g. +447700900201
     * @return string the provider's message ID
     *
     * @throws SmsFailed
     */
    public function send(string $to, string $message): string;
}
