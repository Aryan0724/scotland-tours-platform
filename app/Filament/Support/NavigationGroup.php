<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Support\Contracts\HasLabel;

/** Sidebar groups, in the order of the admin guide (section 1). */
enum NavigationGroup: string implements HasLabel
{
    case Bookings = 'bookings';
    case Fleet = 'fleet';
    case Customers = 'customers';
    case Sales = 'sales';
    case Pricing = 'pricing';
    case Website = 'website';
    case Reports = 'reports';
    case Administration = 'administration';

    public function getLabel(): string
    {
        return match ($this) {
            self::Bookings => 'Bookings',
            self::Fleet => 'Drivers and vehicles',
            self::Customers => 'Customers and partners',
            self::Sales => 'Sales CRM',
            self::Pricing => 'Routes and pricing',
            self::Website => 'Website and messages',
            self::Reports => 'Reports',
            self::Administration => 'Administration',
        };
    }
}
