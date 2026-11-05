<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DocumentType: string implements HasColor, HasLabel
{
    case PhvDriverLicence = 'phv_driver_licence';
    case DrivingLicence = 'driving_licence';
    case PhvVehicleLicence = 'phv_vehicle_licence';
    case Insurance = 'insurance';
    case Mot = 'mot';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::PhvDriverLicence => 'Private hire driver licence',
            self::DrivingLicence => 'DVLA driving licence',
            self::PhvVehicleLicence => 'Private hire vehicle licence',
            self::Insurance => 'Insurance',
            self::Mot => 'MOT certificate',
            self::Other => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PhvDriverLicence => 'info',
            self::DrivingLicence => 'info',
            self::PhvVehicleLicence => 'info',
            self::Insurance => 'info',
            self::Mot => 'info',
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
