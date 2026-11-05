<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Auth\Permission;

/** Payments are created by bookings, refunds and the gateway, never edited by hand. */
final class PaymentPolicy extends PermissionPolicy
{
    protected function viewPermission(): string
    {
        return Permission::BookingsView;
    }

    protected function managePermission(): ?string
    {
        return null;
    }
}
