<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Enums;

use Filament\Support\Contracts\HasLabel;

/** How a driver is paid for each completed trip. */
enum DriverPayModel: string implements HasLabel
{
    /** A share of the trip fare before VAT; the rate is in basis points (7000 = 70%). */
    case Percentage = 'percentage';

    /** A fixed amount per completed trip; the rate is in pence. */
    case PerTrip = 'per_trip';

    /** Paid for the time on the job, from setting off to drop-off; the rate is pence per hour. */
    case Hourly = 'hourly';

    public function getLabel(): string
    {
        return match ($this) {
            self::Percentage => 'Share of fare',
            self::PerTrip => 'Fixed per trip',
            self::Hourly => 'Hourly',
        };
    }
}
