<?php

declare(strict_types=1);

namespace App\Domain\Payments\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentKind: string implements HasColor, HasLabel
{
    case Charge = 'charge';
    case Refund = 'refund';

    public function getLabel(): string
    {
        return match ($this) {
            self::Charge => 'Charge',
            self::Refund => 'Refund',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Charge => 'success',
            self::Refund => 'warning',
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
