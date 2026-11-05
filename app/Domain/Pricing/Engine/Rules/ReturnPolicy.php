<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class ReturnPolicy
{
    public function __construct(
        /** basis points off the return leg; 0 means a straight double fare */
        public int $returnLegDiscountBps = 0,
    ) {
    }
}
