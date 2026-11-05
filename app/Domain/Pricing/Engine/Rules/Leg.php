<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class Leg
{
    public function __construct(
        public float $miles,
        public int $minutes,
    ) {
    }
}
