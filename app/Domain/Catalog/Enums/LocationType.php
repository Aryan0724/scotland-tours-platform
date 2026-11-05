<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LocationType: string implements HasColor, HasLabel
{
    case Airport = 'airport';
    case Station = 'station';
    case City = 'city';
    case Hotel = 'hotel';
    case Venue = 'venue';
    case Destination = 'destination';

    public function getLabel(): string
    {
        return match ($this) {
            self::Airport => 'Airport',
            self::Station => 'Railway station',
            self::City => 'City',
            self::Hotel => 'Hotel',
            self::Venue => 'Venue',
            self::Destination => 'Destination',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Airport => 'info',
            self::Station => 'gray',
            self::City => 'gray',
            self::Hotel => 'success',
            self::Venue => 'warning',
            self::Destination => 'gray',
        };
    }

    /** @return array<string, string> value => label, for selects */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
