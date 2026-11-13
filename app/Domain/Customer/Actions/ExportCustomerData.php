<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Pricing\Engine\Money;

/**
 * Assembles everything the platform holds about one customer, for a GDPR subject-access request.
 * Read-only: it gathers the data, the caller streams it to the requester and logs the export.
 */
final class ExportCustomerData
{
    /** @return array<string, mixed> */
    public function handle(Customer $customer): array
    {
        $customer->loadMissing('bookings');

        return [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'company' => $customer->company,
                'country' => $customer->country,
                'tags' => $customer->tags,
                'notes' => $customer->notes,
                'marketing_opt_in' => $customer->marketing_opt_in,
                'created_at' => $customer->created_at?->toIso8601String(),
            ],
            'bookings' => $customer->bookings->map(fn (Booking $b): array => [
                'reference' => $b->reference,
                'status' => $b->status->value,
                'pickup_at' => $b->pickup_at?->toIso8601String(),
                'total' => Money::pence($b->total_pence)->format(),
            ])->all(),
            'messages' => MessageLog::query()
                ->where('recipient', $customer->email)
                ->orderBy('id')
                ->get()
                ->map(fn (MessageLog $m): array => [
                    'sent_at' => $m->created_at?->toIso8601String(),
                    'channel' => $m->channel->value,
                    'template' => $m->template_key,
                    'status' => $m->status,
                ])->all(),
        ];
    }
}
