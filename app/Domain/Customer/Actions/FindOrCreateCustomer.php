<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Booking\Data\CustomerData;
use App\Domain\Customer\Models\Customer;

/**
 * Matches a booker to an existing customer by email (then phone), so repeat customers
 * keep one history. Merged duplicates resolve to the record they were merged into.
 */
final readonly class FindOrCreateCustomer
{
    public function handle(CustomerData $data, ?int $existingCustomerId = null): Customer
    {
        if ($existingCustomerId !== null) {
            return $this->resolveMerged(Customer::query()->findOrFail($existingCustomerId));
        }

        $customer = null;
        if ($data->email !== null && $data->email !== '') {
            $customer = Customer::query()->where('email', $data->email)->first();
        }

        if ($customer === null && $data->phone !== null && $data->phone !== '') {
            $customer = Customer::query()->where('phone', $data->phone)->first();
        }

        if ($customer !== null) {
            $customer = $this->resolveMerged($customer);
            $customer->fill(array_filter([
                'phone' => $customer->phone ?? $data->phone,
                'company' => $customer->company ?? $data->company,
            ]));
            if ($data->marketingOptIn) {
                $customer->marketing_opt_in = true;
            }
            $customer->save();

            return $customer;
        }

        return Customer::query()->create([
            'name' => $data->name,
            'email' => $data->email,
            'phone' => $data->phone,
            'company' => $data->company,
            'source' => $data->source,
            'marketing_opt_in' => $data->marketingOptIn,
        ]);
    }

    private function resolveMerged(Customer $customer): Customer
    {
        $guard = 0;
        while ($customer->merged_into_id !== null && $guard++ < 5) {
            $customer = Customer::query()->findOrFail($customer->merged_into_id);
        }

        return $customer;
    }
}
