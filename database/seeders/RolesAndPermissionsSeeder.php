<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Auth\Permission as PermissionName;
use App\Support\Auth\Role as RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every permission and the built-in roles with the admin guide's default access.
 * Safe to re-run: new permissions are added; roles keep any changes the owner made,
 * except Super Admin, which always has everything.
 */
final class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (RoleName::cases() as $case) {
            $role = Role::findOrCreate($case->value, 'web');
            if ($role->wasRecentlyCreated || $case === RoleName::SuperAdmin) {
                $role->syncPermissions($case->defaultPermissions());
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
