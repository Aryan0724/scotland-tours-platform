<?php

declare(strict_types=1);

namespace App\Domain\Booking\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CancelledBy: string implements HasColor, HasLabel
{
    case Customer = 'customer';
    case Staff = 'staff';
    case Partner = 'partner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Staff => 'Staff',
            self::Partner => 'Partner',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Customer => 'gray',
            self::Staff => 'gray',
            self::Partner => 'gray',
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
