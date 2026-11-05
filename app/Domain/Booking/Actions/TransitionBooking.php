<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Events\BookingCompleted;
use App\Domain\Booking\Events\BookingConfirmed;
use App\Domain\Booking\Events\BookingStatusChanged;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The only place a booking's status changes. Every move is checked against the
 * allowed flow, recorded in the status history, and announced as an event.
 */
final readonly class TransitionBooking
{
    public function handle(Booking $booking, BookingStatus $to, ?Model $actor = null, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($booking, $to, $actor, $note): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $from = $locked->status;

            if ($from === $to) {
                return $locked;
            }

            if (! $from->canTransitionTo($to)) {
                throw BookingRuleViolation::illegalTransition($from, $to);
            }

            $locked->status = $to;

            if ($to === BookingStatus::Completed) {
                $locked->completed_at = now();
            }

            if ($to === BookingStatus::Confirmed && $from->hasDriver()) {
                // Driver declined or was removed: the job needs a driver again.
                $locked->driver_id = null;
                $locked->vehicle_id = null;
                $locked->assigned_at = null;
            }

            $locked->save();

            $locked->statusChanges()->create([
                'from_status' => $from,
                'to_status' => $to,
                'actor_type' => $actor?->getMorphClass(),
                'actor_id' => $actor?->getKey(),
                'note' => $note,
            ]);

            DB::afterCommit(function () use ($locked, $from, $to): void {
                event(new BookingStatusChanged($locked, $from, $to));

                if ($to === BookingStatus::Confirmed && $from === BookingStatus::Pending) {
                    event(new BookingConfirmed($locked));
                }

                if ($to === BookingStatus::Completed) {
                    event(new BookingCompleted($locked));
                }
            });

            return $locked;
        });
    }
}
