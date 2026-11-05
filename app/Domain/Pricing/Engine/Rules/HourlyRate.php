<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

final readonly class HourlyRate
{
    public function __construct(
        public int $perHourPence,
        public int $minimumHours,
        public ?int $fullDayPence = null,
        public int $fullDayHours = 8,
    ) {
    }
}
