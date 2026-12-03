<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Notifications;

use App\Domain\Customer\Models\Customer;
use App\Domain\Documents\Support\DocumentAttachments;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Messaging\Channels\PushChannel;
use App\Domain\Messaging\Channels\SmsChannel;
use App\Domain\Messaging\Enums\MessageChannel;
use App\Domain\Messaging\Models\MessageTemplate;
use App\Domain\Messaging\Push\PushMessage;
use App\Domain\Messaging\Support\TemplateRenderer;
use App\Models\User;
use App\Settings\NotificationSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A customer, driver or partner message whose wording comes from the editable
 * templates in the admin panel. Each channel is sent only if its template is switched on.
 */
final class TemplatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** The receipt or booking number of the PDF attached to the email, for the message log. */
    public ?string $document = null;

    /** The email subject line as sent, for the message log. */
    public ?string $title = null;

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

        $settings = app(NotificationSettings::class);

        if ($settings->sms_enabled && isset($templates[MessageChannel::Sms->value]) && filled($notifiable->routeNotificationFor('sms', $this))) {
            $channels[] = SmsChannel::class;
        }

        $pushable = $notifiable instanceof User
            || (($notifiable instanceof Customer || $notifiable instanceof Driver) && $notifiable->user_id !== null);

        if ($settings->push_enabled && $pushable && isset($templates[MessageChannel::Push->value])) {
            $channels[] = PushChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $template = $this->templates()[MessageChannel::Mail->value];
        $renderer = app(TemplateRenderer::class);
        $context = $renderer->contextFor($this->subject, $this->extra);

        $this->title = $renderer->render((string) $template->subject, $context);
        $message = (new MailMessage)->subject($this->title);
        foreach (preg_split('/\R{2,}/', trim($renderer->render($template->body, $context))) ?: [] as $paragraph) {
            $message->line($paragraph);
        }

        $attached = app(DocumentAttachments::class)->for($this->templateKey, $this->subject);
        if ($attached !== null) {
            $message->line($attached['note'])->attach($attached['attachment']);
            $this->document = $attached['number'];
        }

        if (isset($context['payment_url']) && $context['payment_url'] !== '') {
            $message->action('Pay securely', (string) $context['payment_url']);
        } elseif (isset($context['manage_url']) && $context['manage_url'] !== '') {
            $message->action('Manage your booking', (string) $context['manage_url']);
        }

        return $message;
    }

    public function toSms(object $notifiable): string
    {
        $template = $this->templates()[MessageChannel::Sms->value];
        $renderer = app(TemplateRenderer::class);

        return $renderer->render($template->body, $renderer->contextFor($this->subject, $this->extra));
    }

    public function toPush(object $notifiable): PushMessage
    {
        $template = $this->templates()[MessageChannel::Push->value];
        $renderer = app(TemplateRenderer::class);
        $context = $renderer->contextFor($this->subject, $this->extra);

        return new PushMessage(
            title: $renderer->render((string) $template->subject, $context),
            body: $renderer->render($template->body, $context),
            data: array_filter([
                'template_key' => $this->templateKey,
                'subject_type' => $this->subject?->getMorphClass(),
                'subject_id' => $this->subject?->getKey() !== null ? (string) $this->subject->getKey() : null,
            ]),
        );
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
