<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Promo codes (operations can run promotions without changing base rates). */
final class PromoCodePolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::PricingView;
    }

    protected function managePermission(): ?string
    {
        return Permission::PromoManage;
    }
}
