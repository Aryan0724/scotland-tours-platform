<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Staff roles and their permissions. */
final class RolePolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::StaffManage;
    }

    protected function managePermission(): ?string
    {
        return Permission::StaffManage;
    }
}
