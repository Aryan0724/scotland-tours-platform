<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Events\BookingChangeRequested;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingChangeRequest;
use App\Domain\Pricing\Engine\ServiceType;
use Carbon\CarbonImmutable;

/**
 * A customer or partner asks to change time, address, passengers or vehicle.
 * The new fare is worked out now so staff and the customer can see the difference
 * before staff approve it (admin guide section 5, change requests).
 */
final readonly class RequestBookingChange
{
    public const CHANGEABLE = ['pickup_at', 'pickup', 'dropoff', 'passengers', 'luggage', 'vehicle_type_id', 'flight_number', 'extras', 'customer_notes'];

    public function __construct(private QuoteJourney $quotes) {}

    /** @param array<string, mixed> $changes */
    public function handle(Booking $booking, array $changes, string $requestedBy): BookingChangeRequest
    {
        if (! $booking->status->isEditable()) {
            throw BookingRuleViolation::notEditable($booking->status);
        }

        $changes = array_intersect_key($changes, array_flip(self::CHANGEABLE));
        if ($changes === []) {
            throw new BookingRuleViolation('Tell us what you would like to change.');
        }

        $requote = array_intersect_key($changes, array_flip(['pickup_at', 'pickup', 'dropoff', 'passengers', 'vehicle_type_id', 'extras'])) !== [];
        $quote = null;

        if ($requote && ! $booking->isReturnLeg()) {
            $hasStoredPlaces = $this->hasResolvablePlaces($booking, $changes);
            if ($hasStoredPlaces) {
                $quote = $this->quotes->handle($this->journeyWith($booking, $changes))['quote'];
            }
        }

        $changeRequest = $booking->changeRequests()->create([
            'requested_by' => $requestedBy,
            'changes' => $changes,
            'new_total_pence' => $quote?->total->pence,
            'new_quote_snapshot' => $quote?->toArray(),
            'status' => ChangeRequestStatus::Pending,
        ]);

        if ($requestedBy !== 'staff') {
            event(new BookingChangeRequested($changeRequest->loadMissing('booking.customer')));
        }

        return $changeRequest;
    }

    /** @param array<string, mixed> $changes */
    private function hasResolvablePlaces(Booking $booking, array $changes): bool
    {
        $hasPickup = isset($changes['pickup'])
            || $booking->pickup_location_id !== null
            || ($booking->pickup_latitude !== null && $booking->pickup_longitude !== null);

        if (! $hasPickup) {
            return false;
        }

        if ($booking->service_type === ServiceType::Hourly) {
            return true;
        }

        return isset($changes['dropoff'])
            || $booking->dropoff_location_id !== null
            || ($booking->dropoff_latitude !== null && $booking->dropoff_longitude !== null);
    }

    /** @param array<string, mixed> $changes */
    public function journeyWith(Booking $booking, array $changes): JourneyData
    {
        $snapshotPromo = $booking->promoCode?->code;

        return new JourneyData(
            service: $booking->service_type,
            vehicleTypeId: (int) ($changes['vehicle_type_id'] ?? $booking->vehicle_type_id),
            pickup: $changes['pickup'] ?? ['location_id' => $booking->pickup_location_id, 'address' => $booking->pickup_address, 'latitude' => $booking->pickup_latitude, 'longitude' => $booking->pickup_longitude],
            dropoff: $booking->service_type === ServiceType::Hourly ? null : ($changes['dropoff'] ?? ['location_id' => $booking->dropoff_location_id, 'address' => $booking->dropoff_address, 'latitude' => $booking->dropoff_latitude, 'longitude' => $booking->dropoff_longitude]),
            pickupAt: isset($changes['pickup_at']) ? CarbonImmutable::parse($changes['pickup_at'], config('app.timezone'))->setTimezone(config('app.timezone')) : CarbonImmutable::instance($booking->pickup_at),
            passengers: (int) ($changes['passengers'] ?? $booking->passengers),
            luggage: (int) ($changes['luggage'] ?? $booking->luggage),
            hours: (int) ($booking->hours ?? 0),
            returnJourney: $booking->returnLeg !== null,
            returnAt: $booking->returnLeg?->pickup_at ? CarbonImmutable::instance($booking->returnLeg->pickup_at) : null,
            extras: $changes['extras'] ?? ($booking->extras ?? []),
            promoCode: $snapshotPromo,
            partnerId: $booking->partner_id,
            flightNumber: $changes['flight_number'] ?? $booking->flight_number,
        );
    }
}
