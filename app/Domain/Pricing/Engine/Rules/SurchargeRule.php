<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class SurchargeRule
{
    /**
     * @param  int  $value  basis points for percent, pence for fixed
     */
    public function __construct(
        public int $id,
        public string $name,
        public AdjustmentKind $kind,
        public int $value,
        public bool $stackable = false,
    ) {
    }
}
