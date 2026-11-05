<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Models\User;
use App\Settings\BusinessSettings;

/**
 * A permitted staff member changes the fare on one booking (admin guide section 4).
 * A written reason is required and the change is recorded in the activity log.
 * The original quote stays on the booking for reference.
 */
final readonly class ChangeFare
{
    public function __construct(private BusinessSettings $business)
    {
    }

    public function handle(Booking $booking, int $newTotalPence, string $reason, User $actor): Booking
    {
        if (trim($reason) === '') {
            throw BookingRuleViolation::fareReasonRequired();
        }

        if ($newTotalPence < 0) {
            throw new BookingRuleViolation('The fare cannot be negative.');
        }

        if ($booking->isReturnLeg()) {
            throw new BookingRuleViolation('Change the fare on the outward booking; the return is paid with it.');
        }

        $old = $booking->total_pence;
        $vatRate = $this->business->vat_registered ? $this->business->vat_rate_bps : 0;

        $booking->forceFill([
            'total_pence' => $newTotalPence,
            'tax_pence' => match (true) {
                $vatRate === 0 => 0,
                $this->business->prices_include_vat => intdiv($newTotalPence * $vatRate + intdiv(10_000 + $vatRate, 2), 10_000 + $vatRate),
                default => intdiv($newTotalPence * $vatRate + 5_000, 10_000),
            },
            'fare_override_reason' => $reason,
            'fare_overridden_by' => $actor->id,
        ])->save();

        activity('booking')
            ->performedOn($booking)
            ->causedBy($actor)
            ->withProperties(['old_total_pence' => $old, 'new_total_pence' => $newTotalPence, 'reason' => $reason])
            ->log('Fare changed manually');

        return $booking;
    }
}
