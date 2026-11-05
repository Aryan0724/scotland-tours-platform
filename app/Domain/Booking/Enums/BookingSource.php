<?php

declare(strict_types=1);

namespace App\Domain\Booking\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BookingSource: string implements HasColor, HasLabel
{
    case Website = 'website';
    case App = 'app';
    case Phone = 'phone';
    case Email = 'email';
    case WalkIn = 'walk_in';
    case PartnerLink = 'partner_link';
    case PartnerStaff = 'partner_staff';
    case Quotation = 'quotation';

    public function getLabel(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::App => 'Customer app',
            self::Phone => 'Phone',
            self::Email => 'Email',
            self::WalkIn => 'Walk-in',
            self::PartnerLink => 'Partner booking link',
            self::PartnerStaff => 'Booked for a partner',
            self::Quotation => 'From a quotation',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Website => 'info',
            self::App => 'info',
            self::Phone => 'gray',
            self::Email => 'gray',
            self::WalkIn => 'gray',
            self::PartnerLink => 'success',
            self::PartnerStaff => 'success',
            self::Quotation => 'warning',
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
