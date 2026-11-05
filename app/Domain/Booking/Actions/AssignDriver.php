<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Events\DriverAssigned;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Rules\DispatchCheck;
use App\Domain\Booking\Rules\DispatchResult;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Models\User;
use App\Settings\BookingSettings;
use Illuminate\Support\Facades\DB;

/**
 * Assigns (or changes) the driver and vehicle on a booking after checking documents,
 * vehicle capacity and clashes with the driver's other jobs.
 */
final readonly class AssignDriver
{
    public function __construct(
        private TransitionBooking $transition,
        private BookingSettings $settings,
    ) {
    }

    /** Run the dispatch checks without assigning, for the dispatch screen. */
    public function check(Booking $booking, Driver $driver, ?Vehicle $vehicle = null): DispatchResult
    {
        $driver->loadMissing(['documents', 'shifts', 'unavailabilities', 'vehicle.documents']);
        $vehicle ??= $driver->vehicle;
        $vehicle?->loadMissing('documents');

        $warnings = [];
        if ($driver->isUnavailableAt($booking->pickup_at)) {
            $warnings[] = 'The driver has marked themselves unavailable at this time.';
        }

        $result = (new DispatchCheck($this->settings->dispatch_buffer_minutes))->evaluate(
            jobStart: $booking->pickup_at->toDateTimeImmutable(),
            jobMinutes: $booking->durationMinutes(),
            passengers: $booking->passengers,
            luggage: $booking->luggage,
            driver: ['status' => $driver->status->value, 'document_expiries' => $driver->documentExpiries()],
            vehicle: $vehicle === null ? null : [
                'status' => $vehicle->status->value,
                'passengers' => $vehicle->passengers,
                'luggage' => $vehicle->luggage,
                'document_expiries' => $vehicle->documentExpiries(),
            ],
            driverJobs: $driver->jobsAround($booking->pickup_at, $booking->id),
            withinShift: $driver->isWithinShift($booking->pickup_at),
        );

        return new DispatchResult($result->blocking, [...$result->warnings, ...$warnings], $result->clashingReferences);
    }

    public function handle(Booking $booking, Driver $driver, User $actor, ?Vehicle $vehicle = null): DispatchResult
    {
        if (! in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Assigned, BookingStatus::Accepted], true)) {
            throw new BookingRuleViolation("A booking that is {$booking->status->getLabel()} can't be given a driver. Confirm it first.");
        }

        $vehicle ??= $driver->vehicle;
        $result = $this->check($booking, $driver, $vehicle);

        if (! $result->canAssign()) {
            throw BookingRuleViolation::dispatchBlocked($result->blocking);
        }

        DB::transaction(function () use ($booking, $driver, $vehicle, $actor): void {
            $previousDriverId = $booking->driver_id;

            // Changing driver on an accepted job sends it back through Assigned.
            if ($booking->status !== BookingStatus::Confirmed) {
                $this->transition->handle($booking, BookingStatus::Confirmed, $actor, 'Driver changed');
                $booking->refresh();
            }

            $booking->forceFill([
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle?->id,
                'assigned_at' => now(),
            ])->save();

            $this->transition->handle($booking, BookingStatus::Assigned, $actor, "Assigned to {$driver->name}");

            DB::afterCommit(fn () => event(new DriverAssigned($booking->refresh(), $previousDriverId)));
        });

        return $result;
    }
}
