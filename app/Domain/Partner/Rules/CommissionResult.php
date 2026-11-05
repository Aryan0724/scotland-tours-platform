<?php

declare(strict_types=1);

namespace App\Domain\Partner\Rules;

final readonly class CommissionResult
{
    public function __construct(
        public int $amountPence,
        public string $kind,
        public int $value,
    ) {
    }
}
