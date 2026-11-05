<?php

declare(strict_types=1);

namespace App\Domain\Booking\Data;

final readonly class CustomerData
{
    public function __construct(
        public string $name,
        public ?string $email,
        public ?string $phone,
        public ?string $company = null,
        public ?string $source = null,
        public bool $marketingOptIn = false,
    ) {
    }

    /** @param array<string, mixed> $input */
    public static function fromArray(array $input): self
    {
        return new self(
            name: trim((string) $input['name']),
            email: isset($input['email']) ? strtolower(trim((string) $input['email'])) : null,
            phone: $input['phone'] ?? null,
            company: $input['company'] ?? null,
            source: $input['source'] ?? null,
            marketingOptIn: (bool) ($input['marketing_opt_in'] ?? false),
        );
    }
}
