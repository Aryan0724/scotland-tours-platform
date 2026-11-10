<?php

declare(strict_types=1);

use App\Support\Auth\Permission as PermissionName;
use App\Support\Auth\Role as RoleName;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * RolesAndPermissionsSeeder never changes roles that already exist (the owner may have
 * edited them), so on a live system the built-in roles would not get the new chat and ticket
 * permissions. This adds them once, following Role::defaultPermissions(). Fresh installs get
 * them from the seeder, which runs after the migrations.
 */
return new class extends Migration
{
    private const NEW = [PermissionName::HelpdeskView, PermissionName::HelpdeskReply, PermissionName::HelpdeskManage];

    public function up(): void
    {
        if (Role::query()->doesntExist()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::NEW as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (RoleName::cases() as $case) {
            $role = Role::query()->where('name', $case->value)->where('guard_name', 'web')->first();
            $grant = array_values(array_intersect(self::NEW, $case->defaultPermissions()));
            if ($role !== null && $grant !== []) {
                $role->givePermissionTo($grant);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permissions stay: removing them would also remove any grants the owner made.
    }
};
