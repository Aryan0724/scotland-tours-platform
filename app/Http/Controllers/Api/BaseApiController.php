<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Customer\Models\Customer;
use App\Http\Controllers\Controller;
use App\Support\Traits\ApiResponseTrait;
use App\Support\Traits\TransactionalTrait;
use Illuminate\Contracts\Auth\Authenticatable;

abstract class BaseApiController extends Controller
{
    use ApiResponseTrait;
    use TransactionalTrait;

    /**
     * Get the authenticated user or null.
     */
    protected function currentUser(): ?Authenticatable
    {
        return request()->user();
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
}
