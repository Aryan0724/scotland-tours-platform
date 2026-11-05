<?php

declare(strict_types=1);

namespace App\Domain\Booking\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasColor, HasLabel
{
    case Card = 'card';
    case PaymentLink = 'payment_link';
    case PayDriver = 'pay_driver';
    case Invoice = 'invoice';

    public function getLabel(): string
    {
        return match ($this) {
            self::Card => 'Card online',
            self::PaymentLink => 'Payment link',
            self::PayDriver => 'Pay the driver',
            self::Invoice => 'Invoice',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Card => 'info',
            self::PaymentLink => 'info',
            self::PayDriver => 'gray',
            self::Invoice => 'gray',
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
