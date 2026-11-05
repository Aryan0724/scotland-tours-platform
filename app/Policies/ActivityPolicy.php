<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** The activity log is read-only. */
final class ActivityPolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::ActivityLogView;
    }

    protected function managePermission(): ?string
    {
        return null;
    }
}
