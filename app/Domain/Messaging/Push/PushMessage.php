<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Push;

/**
 * A push notification payload. Notifications build one of these in their toPush() method.
 */
final readonly class PushMessage
{
    /** @param array<string, string> $data */
    public function __construct(
        public string $title,
        public string $body,
        public array $data = [],
    ) {}
}
