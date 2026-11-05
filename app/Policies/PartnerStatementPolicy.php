<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Monthly partner statements. */
final class PartnerStatementPolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::PartnersView;
    }

    protected function managePermission(): ?string
    {
        return Permission::PartnerStatementsManage;
    }
}
