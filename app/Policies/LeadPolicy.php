<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Crm\Models\Lead;
use App\Models\User;
use App\Support\Auth\Permission;

/** Permissions follow the access table in the admin guide (section 2); the owner can change them per role. */
final class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::CrmView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::CrmManage);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->can(Permission::CrmManage);
    }

    public function restore(User $user, Lead $lead): bool
    {
        return $user->can(Permission::CrmManage);
    }

    public function forceDelete(User $user, Lead $lead): bool
    {
        return false;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->can(Permission::CrmViewAll) || ($user->can(Permission::CrmView) && $lead->assigned_to === $user->id);
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->can(Permission::CrmManage) && ($user->can(Permission::CrmViewAll) || $lead->assigned_to === $user->id || $lead->assigned_to === null);
    }

    public function reassign(User $user, Lead $lead): bool
    {
        return $user->can(Permission::CrmManage) && $user->can(Permission::CrmViewAll);
    }
}
