<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Customer\Models\Customer;
use App\Models\User;

/**
 * Connects a verified account to the customer record with the same email, so past and
 * future bookings show under "My trips". Runs only after the email address is verified;
 * otherwise anyone could sign up with someone else's email and see their trips.
 */
final class LinkCustomerAccount
{
    public function handle(User $user): Customer
    {
        $customer = $user->customer
            ?? Customer::query()->notMerged()->whereNull('user_id')->where('email', strtolower($user->email))->first()
            ?? new Customer(['name' => $user->name, 'email' => strtolower($user->email), 'source' => 'website']);

        $customer->forceFill(['user_id' => $user->id]);
        if (blank($customer->phone) && $user->phone_verified_at !== null) {
            $customer->phone = $user->phone;
        }
        $customer->save();

        return $customer;
    }
}
