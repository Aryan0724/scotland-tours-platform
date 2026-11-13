<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Customer\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Erases a customer's personal data for a GDPR "right to be forgotten" request, while keeping the
 * booking and financial records (now anonymised) for accounting and audit. The customer row stays,
 * scrubbed; any linked login account is scrubbed and switched off so they can no longer sign in.
 */
final class EraseCustomerData
{
    public function handle(Customer $customer, ?User $by = null): void
    {
        DB::transaction(function () use ($customer, $by): void {
            $customer->user()->first()?->forceFill([
                'name' => 'Erased customer',
                'email' => 'erased-'.$customer->user_id.'@erased.invalid',
                'is_active' => false,
            ])->save();

            $customer->forceFill([
                'name' => 'Erased customer',
                'email' => null,
                'phone' => null,
                'company' => null,
                'notes' => null,
                'preferences' => null,
                'tags' => null,
                'marketing_opt_in' => false,
                'blocked_reason' => null,
            ])->save();

            activity('security')
                ->performedOn($customer)
                ->causedBy($by)
                ->log('Erased personal data (GDPR)');
        });
    }
}
