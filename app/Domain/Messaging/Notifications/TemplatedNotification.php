<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Notifications;

use App\Domain\Messaging\Enums\MessageChannel;
use App\Domain\Messaging\Models\MessageTemplate;
use App\Domain\Messaging\Support\TemplateRenderer;
use App\Settings\NotificationSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Twilio\TwilioChannel;
use NotificationChannels\Twilio\TwilioSmsMessage;

/**
 * A customer, driver or partner message whose wording comes from the editable
 * templates in the admin panel. Each channel is sent only if its template is switched on.
 */
final class TemplatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<string, scalar|null> $extra */
    public function __construct(
        public readonly string $templateKey,
        public readonly ?Model $subject = null,
        public readonly array $extra = [],
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        $templates = $this->templates();
        $channels = [];

        if (isset($templates[MessageChannel::Mail->value]) && $notifiable->routeNotificationFor('mail', $this) !== null) {
            $channels[] = 'mail';
        }

        $smsOn = app(NotificationSettings::class)->sms_enabled;
        if ($smsOn && isset($templates[MessageChannel::Sms->value]) && $notifiable->routeNotificationFor('twilio', $this) !== null) {
            $channels[] = TwilioChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $template = $this->templates()[MessageChannel::Mail->value];
        $renderer = app(TemplateRenderer::class);
        $context = $renderer->contextFor($this->subject, $this->extra);

        $message = (new MailMessage())->subject($renderer->render((string) $template->subject, $context));
        foreach (preg_split('/\R{2,}/', trim($renderer->render($template->body, $context))) ?: [] as $paragraph) {
            $message->line($paragraph);
        }

        if (isset($context['payment_url']) && $context['payment_url'] !== '') {
            $message->action('Pay securely', (string) $context['payment_url']);
        } elseif (isset($context['manage_url']) && $context['manage_url'] !== '') {
            $message->action('Manage your booking', (string) $context['manage_url']);
        }

        return $message;
    }

    public function toTwilio(object $notifiable): TwilioSmsMessage
    {
        $template = $this->templates()[MessageChannel::Sms->value];
        $renderer = app(TemplateRenderer::class);

        return (new TwilioSmsMessage())->content($renderer->render($template->body, $renderer->contextFor($this->subject, $this->extra)));
    }

    /** @return array<string, MessageTemplate> */
    private function templates(): array
    {
        return MessageTemplate::query()
            ->where('key', $this->templateKey)
            ->where('is_enabled', true)
            ->get()
            ->keyBy(fn (MessageTemplate $t): string => $t->channel->value)
            ->all();
    }
}
