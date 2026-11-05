<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** CRM quotations. */
final class QuotationPolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::CrmView;
    }

    protected function managePermission(): ?string
    {
        return Permission::CrmManage;
    }
}
