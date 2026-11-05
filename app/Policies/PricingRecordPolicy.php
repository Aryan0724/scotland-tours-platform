<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Routes, zones, locations, vehicle types, rates, surcharges and extras. */
final class PricingRecordPolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::PricingView;
    }

    protected function managePermission(): ?string
    {
        return Permission::PricingManage;
    }
}
