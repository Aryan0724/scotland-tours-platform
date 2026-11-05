<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class FixedFare
{
    public function __construct(
        public int $routeId,
        public int $oneWayPence,
        public ?int $returnPence = null,
        public ?float $miles = null,
        public ?int $minutes = null,
    ) {
    }
}
