<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Sms;

use Illuminate\Http\Client\Factory as Http;

/** Twilio Programmable Messaging (REST API, no SDK needed). */
final readonly class TwilioSms implements SmsSender
{
    public function __construct(
        private Http $http,
        private string $accountSid,
        private string $authToken,
        private ?string $from,
        private ?string $messagingServiceSid = null,
    ) {}

    public function send(string $to, string $message): string
    {
        $payload = ['To' => $to, 'Body' => $message];
        if ($this->messagingServiceSid) {
            $payload['MessagingServiceSid'] = $this->messagingServiceSid;
        } else {
            $payload['From'] = $this->from;
        }

        $response = $this->http->asForm()->withBasicAuth($this->accountSid, $this->authToken)->timeout(10)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", $payload);

        if ($response->failed()) {
            throw new SmsFailed('Twilio: '.($response->json('message') ?? 'HTTP '.$response->status()));
        }

        return (string) $response->json('sid');
    }
}
