<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Fleet\Models\Driver;
use App\Models\User;
use App\Support\Auth\Permission;

/** Permissions follow the access table in the admin guide (section 2); the owner can change them per role. */
final class DriverPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::FleetView);
    }

    public function view(User $user, Driver $driver): bool
    {
        return $user->can(Permission::FleetView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function update(User $user, Driver $driver): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function delete(User $user, Driver $driver): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function restore(User $user, Driver $driver): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function viewPay(User $user, Driver $driver): bool
    {
        return $user->can(Permission::FleetPayView);
    }

    public function managePay(User $user, Driver $driver): bool
    {
        return $user->can(Permission::FleetPayManage);
    }

    public function forceDelete(User $user, Driver $driver): bool
    {
        return false;
    }
}
