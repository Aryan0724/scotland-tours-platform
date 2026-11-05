<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class PartnerTerms
{
    /**
     * @param  array<string, int>  $fixedFares  "routeId:vehicleTypeId" => pence, overriding the public fixed fare
     */
    public function __construct(
        public int $partnerId,
        public string $name,
        public int $discountBps = 0,
        public array $fixedFares = [],
        public bool $active = true,
        public bool $bookingsOnHold = false,
    ) {
    }

    public function fixedFareFor(int $routeId, int $vehicleTypeId): ?int
    {
        return $this->fixedFares[$routeId.':'.$vehicleTypeId] ?? null;
    }
}
