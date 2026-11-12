<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Traits\ApiResponseTrait;
use App\Support\Traits\TransactionalTrait;

abstract class BaseApiController extends Controller
{
    use ApiResponseTrait;
    use TransactionalTrait;

    /**
     * Get the authenticated user or null.
     */
    protected function currentUser(): ?User
    {
        /** @var ?User $user */
        $user = request()->user();

        return $user;
    }

    /**
     * Get the authenticated customer ID if available and email is verified.
     */
    protected function currentCustomerId(): ?int
    {
        $user = $this->currentUser();

        if ($user === null || $user->email_verified_at === null) {
            return null;
        }

        return $user->customer?->id;
    }

    /**
     * Get the authenticated customer model or null.
     */
    protected function currentCustomer(): ?Customer
    {
        $user = $this->currentUser();

        if ($user === null || $user->email_verified_at === null) {
            return null;
        }

        return $user->customer;
    }

    /**
     * Get the active driver model for the authenticated user, or abort.
     */
    protected function currentDriver(): Driver
    {
        $user = $this->currentUser();
        $driver = $user?->driver;

        abort_if($driver === null || $driver->status !== DriverStatus::Active, 403, 'A driver account is required.');

        return $driver;
    }
}
