<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

/** Whether a promo code was applied, and if not, why (shown to the customer). */
final readonly class PromoOutcome
{
    private function __construct(
        public ?string $code,
        public bool $applied,
        public ?int $promoId,
        public ?string $rejectionReason,
    ) {
    }

    public static function none(): self
    {
        return new self(null, false, null, null);
    }

    public static function applied(string $code, int $promoId): self
    {
        return new self($code, true, $promoId, null);
    }

    public static function rejected(string $code, string $reason): self
    {
        return new self($code, false, null, $reason);
    }

    /** @return array{code: ?string, applied: bool, promo_id: ?int, rejection_reason: ?string} */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'applied' => $this->applied,
            'promo_id' => $this->promoId,
            'rejection_reason' => $this->rejectionReason,
        ];
    }
}
