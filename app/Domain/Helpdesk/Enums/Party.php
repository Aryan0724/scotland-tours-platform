<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Who wrote a message or raised a ticket. */
enum Party: string implements HasColor, HasLabel
{
    case Customer = 'customer';
    case Driver = 'driver';
    case Staff = 'staff';

    public function getLabel(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Driver => 'Driver',
            self::Staff => 'Office',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Customer => 'info',
            self::Driver => 'warning',
            self::Staff => 'success',
        };
    }
}
