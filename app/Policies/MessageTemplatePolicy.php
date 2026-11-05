<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Email and SMS templates. */
final class MessageTemplatePolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::MessagingManage;
    }

    protected function managePermission(): ?string
    {
        return Permission::MessagingManage;
    }
}
