<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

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
        $bookings = [];
        foreach ($customer->bookings()->orderBy('id')->get() as $booking) {
            $bookings[] = [
                'reference' => $booking->reference,
                // A backed enum (or plain string) — JSON-encoded to its scalar value either way.
                'status' => $booking->status,
                'pickup_at' => $booking->pickup_at?->toIso8601String(),
                'total' => Money::pence($booking->total_pence)->format(),
            ];
        }

        $messages = [];
        foreach (MessageLog::query()->where('recipient', $customer->email)->orderBy('id')->get() as $message) {
            $messages[] = [
                'sent_at' => $message->created_at?->toIso8601String(),
                'channel' => $message->channel,
                'template' => $message->template_key,
                'status' => $message->status,
            ];
        }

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
            'bookings' => $bookings,
            'messages' => $messages,
        ];
    }
}
