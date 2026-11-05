<?php

declare(strict_types=1);

namespace App\Domain\Customer\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CustomerTag: string implements HasColor, HasLabel
{
    case Vip = 'vip';
    case Corporate = 'corporate';
    case Repeat = 'repeat';
    case HotelGuest = 'hotel_guest';

    public function getLabel(): string
    {
        return match ($this) {
            self::Vip => 'VIP',
            self::Corporate => 'Corporate',
            self::Repeat => 'Repeat',
            self::HotelGuest => 'Hotel guest',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Vip => 'warning',
            self::Corporate => 'info',
            self::Repeat => 'success',
            self::HotelGuest => 'gray',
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
