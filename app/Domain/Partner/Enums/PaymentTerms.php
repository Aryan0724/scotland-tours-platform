<?php

declare(strict_types=1);

namespace App\Domain\Partner\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentTerms: string implements HasColor, HasLabel
{
    case CardPerBooking = 'card_per_booking';
    case MonthlyInvoice = 'monthly_invoice';

    public function getLabel(): string
    {
        return match ($this) {
            self::CardPerBooking => 'Guest pays by card per booking',
            self::MonthlyInvoice => 'Monthly invoice',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::CardPerBooking => 'info',
            self::MonthlyInvoice => 'warning',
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
