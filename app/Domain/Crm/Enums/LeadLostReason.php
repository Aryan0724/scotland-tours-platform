<?php

declare(strict_types=1);

namespace App\Domain\Crm\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadLostReason: string implements HasColor, HasLabel
{
    case Price = 'price';
    case NoResponse = 'no_response';
    case BookedElsewhere = 'booked_elsewhere';
    case NotAvailable = 'not_available';
    case PlansChanged = 'plans_changed';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Price => 'Price too high',
            self::NoResponse => 'No response',
            self::BookedElsewhere => 'Booked elsewhere',
            self::NotAvailable => 'We were not available',
            self::PlansChanged => 'Plans changed',
            self::Other => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Price => 'gray',
            self::NoResponse => 'gray',
            self::BookedElsewhere => 'gray',
            self::NotAvailable => 'gray',
            self::PlansChanged => 'gray',
            self::Other => 'gray',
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
