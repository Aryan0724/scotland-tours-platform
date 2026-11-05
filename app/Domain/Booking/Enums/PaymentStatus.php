<?php

declare(strict_types=1);

namespace App\Domain\Booking\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    case Unpaid = 'unpaid';
    case LinkSent = 'link_sent';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case PayDriver = 'pay_driver';
    case Invoice = 'invoice';
    case CoveredByParent = 'covered_by_parent';

    public function getLabel(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::LinkSent => 'Payment link sent',
            self::Paid => 'Paid',
            self::PartiallyRefunded => 'Partly refunded',
            self::Refunded => 'Refunded',
            self::PayDriver => 'Pay the driver',
            self::Invoice => 'Invoice later',
            self::CoveredByParent => 'Paid with outward journey',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Unpaid => 'danger',
            self::LinkSent => 'warning',
            self::Paid => 'success',
            self::PartiallyRefunded => 'warning',
            self::Refunded => 'gray',
            self::PayDriver => 'info',
            self::Invoice => 'info',
            self::CoveredByParent => 'gray',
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
