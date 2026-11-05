<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Customer\Models\Customer;
use App\Models\User;
use App\Support\Auth\Permission;

/** Permissions follow the access table in the admin guide (section 2); the owner can change them per role. */
final class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::CustomersView);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomersView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::CustomersManage);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomersManage);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomersMerge);
    }

    public function restore(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomersMerge);
    }

    public function forceDelete(User $user, Customer $customer): bool
    {
        return false;
    }

    public function merge(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomersMerge);
    }

    public function block(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomersManage);
    }

    public function export(User $user): bool
    {
        return $user->can(Permission::DataExport);
    }
}
