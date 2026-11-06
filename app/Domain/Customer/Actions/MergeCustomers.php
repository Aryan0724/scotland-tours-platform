<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Models\Lead;
use App\Domain\Customer\Models\Customer;
use App\Domain\Pricing\Models\PromoRedemption;
use App\Models\User;
use Elegantly\Invoices\Models\Invoice;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Merge a duplicate customer into the one to keep (admin guide section 8).
 * Bookings and leads move across, missing details are filled in, and the duplicate
 * is soft-deleted with a pointer to the survivor so old links still resolve.
 */
final class MergeCustomers
{
    public function handle(Customer $keep, Customer $duplicate, ?User $by = null): Customer
    {
        if ($keep->is($duplicate)) {
            throw new InvalidArgumentException('A customer cannot be merged into itself.');
        }
        if ($duplicate->merged_into_id !== null) {
            throw new InvalidArgumentException('That customer has already been merged.');
        }

        return DB::transaction(function () use ($keep, $duplicate, $by): Customer {
            Booking::query()->where('customer_id', $duplicate->id)->update(['customer_id' => $keep->id]);
            Lead::query()->where('customer_id', $duplicate->id)->update(['customer_id' => $keep->id]);
            PromoRedemption::query()->where('customer_id', $duplicate->id)->update(['customer_id' => $keep->id]);
            Invoice::query()->where('buyer_type', $duplicate->getMorphClass())->where('buyer_id', $duplicate->id)->update(['buyer_id' => $keep->id]); // receipts // keeps once-per-customer promo limits honest

            foreach (['email', 'phone', 'company', 'country', 'source', 'preferences'] as $field) {
                if (blank($keep->{$field}) && filled($duplicate->{$field})) {
                    $keep->{$field} = $duplicate->{$field};
                }
            }
            $keep->tags = array_values(array_unique([...($keep->tags ?? []), ...($duplicate->tags ?? [])]));
            $keep->notes = trim(implode("\n\n", array_filter([$keep->notes, $duplicate->notes])));
            $keep->marketing_opt_in = $keep->marketing_opt_in || $duplicate->marketing_opt_in;
            if ($keep->user_id === null && $duplicate->user_id !== null) {
                $userId = $duplicate->user_id;
                $duplicate->forceFill(['user_id' => null])->saveQuietly(); // unique column
                $keep->user_id = $userId;
            }
            $keep->save();

            $duplicate->forceFill(['merged_into_id' => $keep->id])->save();
            $duplicate->delete();

            activity('customers')
                ->performedOn($keep)
                ->causedBy($by)
                ->withProperties(['merged_customer_id' => $duplicate->id, 'merged_name' => $duplicate->name])
                ->log('Customer merged');

            return $keep->refresh();
        });
    }
}
