<?php

declare(strict_types=1);

namespace App\Domain\Partner\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PartnerType: string implements HasColor, HasLabel
{
    case Hotel = 'hotel';
    case TravelAgent = 'travel_agent';
    case Venue = 'venue';
    case Corporate = 'corporate';

    public function getLabel(): string
    {
        return match ($this) {
            self::Hotel => 'Hotel or guest house',
            self::TravelAgent => 'Travel agent or tour operator',
            self::Venue => 'Venue or event company',
            self::Corporate => 'Corporate client',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Hotel => 'success',
            self::TravelAgent => 'info',
            self::Venue => 'warning',
            self::Corporate => 'gray',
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
