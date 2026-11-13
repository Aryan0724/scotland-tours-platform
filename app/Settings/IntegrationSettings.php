<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Email and SMS providers and their keys, managed in Settings › Email and SMS providers.
 * Secrets are stored encrypted with the app key and never shown again after saving.
 */
final class IntegrationSettings extends Settings
{
    // ---- Email ----
    public string $mail_provider;          // smtp | postmark | mailgun | log

    public string $mail_from_address;

    public string $mail_from_name;

    public ?string $smtp_host;

    public ?int $smtp_port;

    public ?string $smtp_username;

    public ?string $smtp_password;

    public ?string $smtp_encryption;       // tls | ssl | null

    public ?string $postmark_token;

    public ?string $mailgun_domain;

    public ?string $mailgun_secret;

    public ?string $mailgun_endpoint;      // api.mailgun.net or api.eu.mailgun.net

    // ---- SMS ----
    public string $sms_provider;           // twilio | vonage | log

    public ?string $sms_from;              // sender number or alphanumeric ID (e.g. ScotTours)

    public ?string $twilio_account_sid;

    public ?string $twilio_auth_token;

    public ?string $twilio_messaging_service_sid;

    public ?string $vonage_api_key;

    public ?string $vonage_api_secret;

    // ---- Push (FCM) ----
    public string $fcm_provider;              // fcm | log

    public ?string $fcm_project_id;

    public ?string $fcm_credentials_json;     // Service-account JSON, encrypted

    // ---- Verification codes ----
    public int $code_length;

    public int $code_ttl_minutes;

    public int $code_max_attempts;

    public int $code_resend_seconds;

    public bool $require_phone_verification;

    public static function group(): string
    {
        return 'integrations';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['smtp_password', 'postmark_token', 'mailgun_secret', 'twilio_auth_token', 'vonage_api_secret', 'fcm_credentials_json'];
    }
}
