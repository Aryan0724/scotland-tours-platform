<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Support\Auth\Permission;

/** Permissions follow the access table in the admin guide (section 2); the owner can change them per role. */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::StaffManage);
    }

    public function view(User $user, User $staffMember): bool
    {
        return $user->can(Permission::StaffManage);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::StaffManage);
    }

    public function update(User $user, User $staffMember): bool
    {
        return $user->can(Permission::StaffManage);
    }

    public function restore(User $user, User $staffMember): bool
    {
        return $user->can(Permission::StaffManage);
    }

    public function forceDelete(User $user, User $staffMember): bool
    {
        return false;
    }

    public function delete(User $user, User $staffMember): bool
    {
        // Accounts are switched off, not deleted, so the activity log keeps its history.
        return false;
    }

    public function deactivate(User $user, User $staffMember): bool
    {
        return $user->can(Permission::StaffManage) && $user->isNot($staffMember);
    }
}
