<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Support;

use App\Settings\IntegrationSettings;
use Illuminate\Mail\MailManager;
use Throwable;

/**
 * Points Laravel's mailer at the email provider chosen in the admin panel. Applied at boot
 * and before every queued job, so a change of provider or key takes effect without a deploy.
 * If settings can't be read (fresh install, before migrations) the .env mail config stays.
 */
final readonly class MailConfigurator
{
    public function __construct(private MailManager $mail) {}

    public function apply(bool $refresh = false): void
    {
        // Settings load lazily on first property read, so the read itself must be guarded:
        // before migrations (fresh install, package discovery) the settings table doesn't exist.
        try {
            $s = app(IntegrationSettings::class);
            if ($refresh) {
                $s->refresh();
            }
            $provider = $s->mail_provider;
        } catch (Throwable) {
            return;
        }

        $mailer = match ($provider) {
            'smtp' => ['transport' => 'smtp', 'host' => $s->smtp_host, 'port' => $s->smtp_port ?? 587, 'username' => $s->smtp_username,
                'password' => $s->smtp_password, 'scheme' => $s->smtp_encryption === 'ssl' ? 'smtps' : 'smtp', 'timeout' => 15],
            'postmark' => ['transport' => 'postmark', 'token' => $s->postmark_token],
            'mailgun' => ['transport' => 'mailgun', 'domain' => $s->mailgun_domain, 'secret' => $s->mailgun_secret, 'endpoint' => $s->mailgun_endpoint ?: 'api.mailgun.net', 'scheme' => 'https'],
            default => ['transport' => 'log', 'channel' => null],
        };

        config([
            'mail.default' => 'site',
            'mail.mailers.site' => $mailer,
            'mail.from.address' => $s->mail_from_address,
            'mail.from.name' => $s->mail_from_name,
            // Postmark and Mailgun read their keys from services.php.
            'services.postmark.token' => $s->postmark_token,
            'services.mailgun' => ['domain' => $s->mailgun_domain, 'secret' => $s->mailgun_secret, 'endpoint' => $s->mailgun_endpoint ?: 'api.mailgun.net', 'scheme' => 'https'],
        ]);

        $this->mail->purge('site');
    }
}
