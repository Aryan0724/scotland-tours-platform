<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Pricing\Engine\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a customer may see about their booking. Internal notes, flags and fare history
 * are never exposed. Driver details appear only once the driver has accepted.
 *
 * @mixin Booking
 */
final class BookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $showDriver = in_array($this->status, [BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress], true);

        return [
            'reference' => $this->reference,
            'status' => ['value' => $this->status->value, 'label' => $this->status->getLabel()],
            'payment_status' => ['value' => $this->payment_status->value, 'label' => $this->payment_status->getLabel()],
            'service' => $this->service_type->value,
            'pickup_at' => $this->pickup_at->timezone(config('app.timezone'))->toIso8601String(),
            'pickup' => ['address' => $this->pickup_address, 'latitude' => $this->pickup_latitude, 'longitude' => $this->pickup_longitude],
            'dropoff' => $this->dropoff_address ? ['address' => $this->dropoff_address, 'latitude' => $this->dropoff_latitude, 'longitude' => $this->dropoff_longitude] : null,
            'hours' => $this->hours,
            'flight_number' => $this->flight_number,
            'passengers' => $this->passengers,
            'luggage' => $this->luggage,
            'vehicle_type' => VehicleTypeResource::make($this->whenLoaded('vehicleType')),
            'extras' => $this->extras ?? [],
            'lead_passenger_name' => $this->lead_passenger_name,
            'notes' => $this->customer_notes,
            'total' => ['pence' => $this->total_pence, 'formatted' => Money::pence($this->total_pence)->format()],
            'paid' => ['pence' => $this->paid_pence, 'formatted' => Money::pence($this->paid_pence)->format()],
            'refunded' => ['pence' => $this->refunded_pence, 'formatted' => Money::pence($this->refunded_pence)->format()],
            'fare_lines' => $this->quote_snapshot['outward_lines'] ?? $this->quote_snapshot['lines'] ?? [],
            'free_waiting_minutes' => $this->quote_snapshot['free_waiting_minutes'] ?? null,
            'driver' => $showDriver && $this->driver ? [
                'first_name' => $this->driver->first_name,
                'phone' => $this->driver->phone,
                'photo_url' => $this->driver->getFirstMediaUrl('photo') ?: null,
            ] : null,
            'vehicle' => $showDriver && $this->vehicle ? [
                'description' => trim("{$this->vehicle->colour} {$this->vehicle->make} {$this->vehicle->model}"),
                'registration' => $this->vehicle->registration,
            ] : null,
            'return_booking' => $this->whenLoaded('returnLeg', fn () => $this->returnLeg ? self::make($this->returnLeg) : null),
            'can_change' => $this->status->isEditable(),
            'can_cancel' => $this->status->canTransitionTo(BookingStatus::Cancelled),
        ];
    }
}
