<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PageTemplate: string implements HasColor, HasLabel
{
    case Airport = 'airport';
    case City = 'city';
    case Route = 'route';
    case Service = 'service';
    case Partner = 'partner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Airport => 'Airport',
            self::City => 'City',
            self::Route => 'Route',
            self::Service => 'Service',
            self::Partner => 'Hotel partner',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Airport => 'info',
            self::City => 'gray',
            self::Route => 'success',
            self::Service => 'warning',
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
