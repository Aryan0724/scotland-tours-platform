<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Sms;

use Illuminate\Http\Client\Factory as Http;

/** Vonage (Nexmo) SMS API. */
final readonly class VonageSms implements SmsSender
{
    public function __construct(private Http $http, private string $key, private string $secret, private string $from) {}

    public function send(string $to, string $message): string
    {
        $response = $this->http->asForm()->timeout(10)->post('https://rest.nexmo.com/sms/json', [
            'api_key' => $this->key,
            'api_secret' => $this->secret,
            'from' => $this->from,
            'to' => ltrim($to, '+'),
            'text' => $message,
        ]);

        $first = $response->json('messages.0') ?? [];
        if ($response->failed() || (string) ($first['status'] ?? '1') !== '0') {
            throw new SmsFailed('Vonage: '.($first['error-text'] ?? 'HTTP '.$response->status()));
        }

        return (string) ($first['message-id'] ?? '');
    }
}
