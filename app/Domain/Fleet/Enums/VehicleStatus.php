<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VehicleStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case InService = 'in_service';
    case OffRoad = 'off_road';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::InService => 'In service',
            self::OffRoad => 'Off road',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::InService => 'warning',
            self::OffRoad => 'danger',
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
