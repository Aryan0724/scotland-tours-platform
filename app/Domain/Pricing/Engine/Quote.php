<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

use App\Domain\Pricing\Engine\Rules\Leg;

/**
 * The result of pricing a journey. Stored as a snapshot on the booking so that
 * later rate changes never alter a fare that was already agreed.
 */
final readonly class Quote
{
    /**
     * @param  list<FareLine>  $lines
     */
    public function __construct(
        public array $lines,
        public Money $total,
        public Money $tax,
        public bool $taxIncluded,
        public ?Leg $outwardLeg,
        public ?int $routeId,
        public int $freeWaitingMinutes,
        public PromoOutcome $promo,
        public ?int $partnerId,
        public string $engineVersion = PricingEngine::VERSION,
    ) {
    }

    public function netOfTax(): Money
    {
        return $this->total->minus($this->tax);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'engine_version' => $this->engineVersion,
            'lines' => array_map(static fn (FareLine $l): array => $l->toArray(), $this->lines),
            'total_pence' => $this->total->pence,
            'tax_pence' => $this->tax->pence,
            'tax_included' => $this->taxIncluded,
            'route_id' => $this->routeId,
            'partner_id' => $this->partnerId,
            'miles' => $this->outwardLeg?->miles,
            'minutes' => $this->outwardLeg?->minutes,
            'free_waiting_minutes' => $this->freeWaitingMinutes,
            'promo' => $this->promo->toArray(),
        ];
    }
}
