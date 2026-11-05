<?php

declare(strict_types=1);

namespace App\Domain\Crm\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadService: string implements HasColor, HasLabel
{
    case Transfer = 'transfer';
    case Tour = 'tour';
    case Wedding = 'wedding';
    case Corporate = 'corporate';
    case Event = 'event';

    public function getLabel(): string
    {
        return match ($this) {
            self::Transfer => 'Transfer',
            self::Tour => 'Tour',
            self::Wedding => 'Wedding',
            self::Corporate => 'Corporate travel',
            self::Event => 'Event transport',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Transfer => 'gray',
            self::Tour => 'info',
            self::Wedding => 'warning',
            self::Corporate => 'gray',
            self::Event => 'gray',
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
