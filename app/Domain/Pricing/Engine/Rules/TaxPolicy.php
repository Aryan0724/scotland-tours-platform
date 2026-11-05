<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class TaxPolicy
{
    public function __construct(
        public int $rateBps = 2000,
        public bool $pricesIncludeTax = true,
        public bool $enabled = true,
    ) {
    }
}
