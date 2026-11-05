<?php

declare(strict_types=1);

namespace App\Domain\Payments\Data;

final readonly class GatewayResult
{
    /** @param array<string, mixed> $meta */
    public function __construct(
        public bool $successful,
        public ?string $reference = null,
        public ?string $clientSecret = null,
        public ?string $url = null,
        public ?string $error = null,
        public array $meta = [],
    ) {
    }

    public static function failed(string $error): self
    {
        return new self(false, error: $error);
    }
}
