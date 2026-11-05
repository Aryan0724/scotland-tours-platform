<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Driver and vehicle documents. */
final class DocumentPolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::FleetView;
    }

    protected function managePermission(): ?string
    {
        return Permission::FleetManage;
    }
}
