<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Events\BookingChanged;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\BookingChangeRequest;
use App\Domain\Pricing\Infrastructure\PlaceResolver;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff approve or reject a change request. On approval the booking is updated, the
 * fare recalculated (if the change affects it), the driver told, and an updated
 * confirmation sent. Any price difference is settled separately (payment link or refund).
 */
final readonly class ReviewChangeRequest
{
    public function __construct(
        private PlaceResolver $places,
        private TransitionBooking $transition,
    ) {}

    public function approve(BookingChangeRequest $request, User $reviewer, ?string $note = null): BookingChangeRequest
    {
        if ($request->status !== ChangeRequestStatus::Pending) {
            throw new BookingRuleViolation('This change request has already been reviewed.');
        }

        $booking = $request->booking;
        if (! $booking->status->isEditable()) {
            throw BookingRuleViolation::notEditable($booking->status);
        }

        DB::transaction(function () use ($request, $reviewer, $note, $booking): void {
            $changes = $request->changes;
            $updates = array_intersect_key($changes, array_flip(['pickup_at', 'passengers', 'luggage', 'vehicle_type_id', 'flight_number', 'extras', 'customer_notes']));

            foreach (['pickup', 'dropoff'] as $end) {
                if (isset($changes[$end])) {
                    $place = $this->places->resolve($changes[$end]) ?? throw BookingRuleViolation::unknownPlace($end === 'pickup' ? 'pick-up' : 'drop-off');
                    $updates["{$end}_location_id"] = $place->locationId;
                    $updates["{$end}_address"] = $changes[$end]['address'] ?? $place->label;
                    $updates["{$end}_latitude"] = $place->latitude;
                    $updates["{$end}_longitude"] = $place->longitude;
                }
            }

            $booking->fill($updates);

            if ($request->new_total_pence !== null) {
                $booking->forceFill([
                    'quote_snapshot' => $request->new_quote_snapshot,
                    'total_pence' => $request->new_total_pence,
                    'tax_pence' => (int) ($request->new_quote_snapshot['tax_pence'] ?? 0),
                ]);

                if ($booking->balancePence() > 0 && in_array($booking->payment_status, [PaymentStatus::Paid, PaymentStatus::LinkSent, PaymentStatus::PartiallyRefunded], true)) {
                    $booking->forceFill(['payment_status' => PaymentStatus::Unpaid]);
                } elseif ($booking->balancePence() === 0 && $booking->paid_pence > 0 && $booking->payment_status === PaymentStatus::Unpaid) {
                    $booking->forceFill(['payment_status' => PaymentStatus::Paid]);
                }
            }

            $driverChangedTrip = $booking->driver_id !== null && $booking->isDirty(['pickup_at', 'pickup_address', 'dropoff_address', 'passengers', 'vehicle_type_id']);
            $booking->save();

            $request->forceFill([
                'status' => ChangeRequestStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ])->save();

            // A different vehicle type or time may no longer suit the assigned driver: re-dispatch.
            if ($driverChangedTrip && isset($updates['vehicle_type_id'])) {
                $this->transition->handle($booking, BookingStatus::Confirmed, $reviewer, 'Vehicle changed: needs re-dispatch');
            }

            DB::afterCommit(fn () => event(new BookingChanged($booking->refresh(), $changes)));
        });

        return $request->refresh();
    }

    public function reject(BookingChangeRequest $request, User $reviewer, string $note): BookingChangeRequest
    {
        if ($request->status !== ChangeRequestStatus::Pending) {
            throw new BookingRuleViolation('This change request has already been reviewed.');
        }

        $request->forceFill([
            'status' => ChangeRequestStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ])->save();

        return $request;
    }
}
