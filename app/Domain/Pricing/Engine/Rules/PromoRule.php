<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class PromoRule
{
    /**
     * @param  list<int>  $vehicleTypeIds  empty = any vehicle
     * @param  list<int>  $routeIds  empty = any route (including distance-priced journeys)
     */
    public function __construct(
        public int $id,
        public string $code,
        public AdjustmentKind $kind,
        public int $value,
        public ?\DateTimeImmutable $startsAt = null,
        public ?\DateTimeImmutable $endsAt = null,
        public ?int $usageLimit = null,
        public int $timesUsed = 0,
        public int $minimumFarePence = 0,
        public array $vehicleTypeIds = [],
        public array $routeIds = [],
        public bool $active = true,
    ) {
    }
}
