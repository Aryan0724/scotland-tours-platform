<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Push;

use App\Settings\IntegrationSettings;
use Illuminate\Http\Client\Factory as Http;

/**
 * Builds the push sender chosen in Settings › Email and SMS providers. Changing provider
 * or keys there takes effect on the next message; nothing needs redeploying.
 */
final class PushManager
{
    private ?PushSender $override = null;

    public function __construct(private readonly Http $http) {}

    public function sender(): PushSender
    {
        if ($this->override !== null) {
            return $this->override;
        }

        $s = app(IntegrationSettings::class);

        return match ($s->fcm_provider) {
            'fcm' => new FcmPush($this->http, (string) $s->fcm_project_id, (string) $s->fcm_credentials_json),
            default => app(LogPush::class),
        };
    }

    public function send(string $token, PushMessage $message): string
    {
        return $this->sender()->send($token, $message);
    }

    /** Tests swap in a fake sender. */
    public function fake(?PushSender $sender = null): PushSender
    {
        return $this->override = $sender ?? new LogPush;
    }
}
