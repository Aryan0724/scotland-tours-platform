<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Website pages, reviews and banners. */
final class ContentPolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::ContentManage;
    }

    protected function managePermission(): ?string
    {
        return Permission::ContentManage;
    }
}
