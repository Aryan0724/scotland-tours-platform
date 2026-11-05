<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Booking\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A trip as the driver sees it: where, when, who and what to collect. No prices unless
 * the customer pays the driver, and no internal notes.
 *
 * @mixin Booking
 */
final class DriverJobResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $collect = $this->payment_method->value === 'pay_driver' ? max(0, $this->total_pence - $this->paid_pence) : 0;

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => ['value' => $this->status->value, 'label' => $this->status->getLabel()],
            'next_statuses' => array_values(array_map(fn ($s): string => $s->value, array_filter($this->status->allowedNext(), fn ($s): bool => $this->status->driverMayMoveTo($s)))),
            'pickup_at' => $this->pickup_at->timezone(config('app.timezone'))->toIso8601String(),
            'pickup' => ['address' => $this->pickup_address, 'latitude' => $this->pickup_latitude, 'longitude' => $this->pickup_longitude, 'meeting_point' => $this->pickupLocation?->meeting_point],
            'dropoff' => $this->dropoff_address ? ['address' => $this->dropoff_address, 'latitude' => $this->dropoff_latitude, 'longitude' => $this->dropoff_longitude] : null,
            'hours' => $this->hours,
            'flight_number' => $this->flight_number,
            'passenger' => [
                'name' => $this->lead_passenger_name ?: $this->customer->name,
                'phone' => $this->lead_passenger_phone ?: $this->customer->phone,
            ],
            'passengers' => $this->passengers,
            'luggage' => $this->luggage,
            'extras' => $this->extras ?? [],
            'notes' => $this->customer_notes,
            'flags' => $this->flags ?? [],
            'vehicle_type' => $this->vehicleType?->name,
            'collect_pence' => $collect,
            'free_waiting_minutes' => $this->quote_snapshot['free_waiting_minutes'] ?? null,
        ];
    }
}
