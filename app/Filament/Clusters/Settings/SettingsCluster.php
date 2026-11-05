<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings;

use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Groups the settings screens (admin guide section 14) under one menu item. */
class SettingsCluster extends Cluster
{
    protected static ?string $slug = 'settings';

    protected static ?string $navigationLabel = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?int $navigationSort = 10;
}
