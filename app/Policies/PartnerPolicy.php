<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Partner\Models\Partner;
use App\Models\User;
use App\Support\Auth\Permission;

/** Permissions follow the access table in the admin guide (section 2); the owner can change them per role. */
final class PartnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::PartnersView);
    }

    public function view(User $user, Partner $partner): bool
    {
        return $user->can(Permission::PartnersView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::PartnersManage);
    }

    public function update(User $user, Partner $partner): bool
    {
        return $user->can(Permission::PartnersManage);
    }

    public function delete(User $user, Partner $partner): bool
    {
        return $user->can(Permission::PartnerTermsManage);
    }

    public function restore(User $user, Partner $partner): bool
    {
        return $user->can(Permission::PartnerTermsManage);
    }

    public function forceDelete(User $user, Partner $partner): bool
    {
        return false;
    }

    /** Rates and commission: Super Admin only by default (admin guide section 9). */
    public function manageTerms(User $user, ?Partner $partner = null): bool
    {
        return $user->can(Permission::PartnerTermsManage);
    }

    public function manageStatements(User $user): bool
    {
        return $user->can(Permission::PartnerStatementsManage) || $user->can(Permission::PartnerTermsManage);
    }
}
