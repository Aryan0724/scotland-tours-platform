<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class ExtraPrice
{
    public function __construct(
        public string $code,
        public string $name,
        public int $pricePence,
        public bool $perLeg = true,
        public bool $airportPickupOnly = false,
        public bool $freeOnAirportPickup = false,
        public int $maxQuantity = 10,
    ) {
    }
}
