<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class DistanceRate
{
    public function __construct(
        public int $perMilePence,
        public int $minimumFarePence,
        public int $startingFeePence = 0,
    ) {
    }
}
