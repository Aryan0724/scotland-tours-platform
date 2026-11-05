<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\HorizonApplicationServiceProvider;

/** The queue dashboard at /horizon: Super Admins only, outside local development. */
class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    protected function gate(): void
    {
        Gate::define('viewHorizon', fn (?User $user = null): bool => $user !== null
            && $user->is_active
            && $user->hasRole(Role::SuperAdmin->value));
    }
}
