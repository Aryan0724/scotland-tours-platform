<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Support\Auth\Permission;
use Filament\Pages\SettingsPage;

/** Settings pages need "manage settings"; every save is written to the activity log. */
abstract class BaseSettingsPage extends SettingsPage
{
    protected static ?string $cluster = SettingsCluster::class;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(Permission::SettingsManage);
    }

    protected function afterSave(): void
    {
        activity('settings')
            ->causedBy(auth()->user())
            ->withProperties(['group' => app(static::getSettings())::group()])
            ->log('Settings changed: '.static::getNavigationLabel());
    }
}
