<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Sms;

use App\Domain\Auth\Support\Phone;
use App\Settings\IntegrationSettings;
use Illuminate\Http\Client\Factory as Http;

/**
 * Builds the SMS sender chosen in Settings › Email and SMS providers. Changing provider
 * or keys there takes effect on the next message; nothing needs redeploying.
 */
final class SmsManager
{
    private ?SmsSender $override = null;

    public function __construct(private readonly Http $http) {}

    public function sender(): SmsSender
    {
        if ($this->override !== null) {
            return $this->override;
        }

        $s = app(IntegrationSettings::class);

        return match ($s->sms_provider) {
            'twilio' => new TwilioSms($this->http, (string) $s->twilio_account_sid, (string) $s->twilio_auth_token, $s->sms_from, $s->twilio_messaging_service_sid),
            'vonage' => new VonageSms($this->http, (string) $s->vonage_api_key, (string) $s->vonage_api_secret, (string) ($s->sms_from ?: 'ScotTours')),
            default => app(LogSms::class),
        };
    }

    public function send(string $to, string $message): string
    {
        return $this->sender()->send(self::normalise($to), $message);
    }

    /**
     * Providers want E.164 (+447400123456). Numbers come in as people typed them
     * ("+44 7400 123456", "07400 123456"); a number without a country code is read as UK.
     */
    public static function normalise(string $to): string
    {
        return Phone::toE164($to, 'GB') ?? $to;
    }

    /** Tests swap in a fake sender. */
    public function fake(?SmsSender $sender = null): SmsSender
    {
        return $this->override = $sender ?? new LogSms();
    }
}
