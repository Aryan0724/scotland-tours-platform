<?php

declare(strict_types=1);

namespace App\Domain\Partner\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PartnerRateType: string implements HasColor, HasLabel
{
    case None = 'none';
    case Discount = 'discount';
    case FixedFares = 'fixed_fares';

    public function getLabel(): string
    {
        return match ($this) {
            self::None => 'Standard prices',
            self::Discount => 'Percentage discount',
            self::FixedFares => 'Special fixed fares',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::None => 'gray',
            self::Discount => 'info',
            self::FixedFares => 'success',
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
