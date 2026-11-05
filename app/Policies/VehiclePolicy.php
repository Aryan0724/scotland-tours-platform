<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Fleet\Models\Vehicle;
use App\Models\User;
use App\Support\Auth\Permission;

/** Permissions follow the access table in the admin guide (section 2); the owner can change them per role. */
final class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::FleetView);
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return $user->can(Permission::FleetView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function restore(User $user, Vehicle $vehicle): bool
    {
        return $user->can(Permission::FleetManage);
    }

    public function forceDelete(User $user, Vehicle $vehicle): bool
    {
        return false;
    }
}
