<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.mail_provider', env('MAIL_MAILER') === 'smtp' ? 'smtp' : 'log');
        $this->migrator->add('integrations.mail_from_address', env('MAIL_FROM_ADDRESS', 'bookings@example.com'));
        $this->migrator->add('integrations.mail_from_name', env('MAIL_FROM_NAME', 'Scotland Tours'));
        $this->migrator->add('integrations.smtp_host', env('MAIL_HOST'));
        $this->migrator->add('integrations.smtp_port', env('MAIL_PORT') ? (int) env('MAIL_PORT') : 587);
        $this->migrator->add('integrations.smtp_username', env('MAIL_USERNAME'));
        $this->migrator->addEncrypted('integrations.smtp_password', env('MAIL_PASSWORD'));
        $this->migrator->add('integrations.smtp_encryption', 'tls');
        $this->migrator->addEncrypted('integrations.postmark_token', null);
        $this->migrator->add('integrations.mailgun_domain', null);
        $this->migrator->addEncrypted('integrations.mailgun_secret', null);
        $this->migrator->add('integrations.mailgun_endpoint', 'api.eu.mailgun.net');

        $this->migrator->add('integrations.sms_provider', env('TWILIO_ACCOUNT_SID') ? 'twilio' : 'log');
        $this->migrator->add('integrations.sms_from', env('TWILIO_FROM'));
        $this->migrator->add('integrations.twilio_account_sid', env('TWILIO_ACCOUNT_SID'));
        $this->migrator->addEncrypted('integrations.twilio_auth_token', env('TWILIO_AUTH_TOKEN'));
        $this->migrator->add('integrations.twilio_messaging_service_sid', null);
        $this->migrator->add('integrations.vonage_api_key', null);
        $this->migrator->addEncrypted('integrations.vonage_api_secret', null);

        $this->migrator->add('integrations.code_length', 6);
        $this->migrator->add('integrations.code_ttl_minutes', 10);
        $this->migrator->add('integrations.code_max_attempts', 5);
        $this->migrator->add('integrations.code_resend_seconds', 60);
        $this->migrator->add('integrations.require_phone_verification', false);
    }
};
