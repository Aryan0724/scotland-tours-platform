<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\CancelledBy;
use App\Domain\Booking\Events\BookingCancelled;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Rules\CancellationOutcome;
use App\Domain\Booking\Rules\CancellationPolicy;
use App\Settings\CancellationSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a booking and works out the refund from the cancellation policy (admin guide
 * section 5). The refund itself is a separate step (RefundBooking) because refunds need
 * permission: a customer's cancellation leaves the refund waiting for staff approval when
 * Settings say so; staff with the refund permission can refund in the same step.
 */
final readonly class CancelBooking
{
    public function __construct(
        private TransitionBooking $transition,
        private CancellationSettings $settings,
        private RefundBooking $refunds,
    ) {}

    public function preview(Booking $booking): CancellationOutcome
    {
        return (new CancellationPolicy($this->settings->rules))->evaluate(
            $booking->refundablePence(),
            $booking->pickup_at->toDateTimeImmutable(),
            now()->toDateTimeImmutable(),
        );
    }

    /**
     * @param  bool  $refundNow  refund straight away (staff with permission, or policy allows auto refunds)
     * @param  int|null  $refundOverridePence  staff may refund a different amount (needs the refund permission)
     */
    public function handle(
        Booking $booking,
        CancelledBy $by,
        string $reason,
        ?Model $actor = null,
        bool $refundNow = false,
        ?int $refundOverridePence = null,
    ): CancellationOutcome {
        if (! $booking->status->canTransitionTo(BookingStatus::Cancelled)) {
            throw BookingRuleViolation::illegalTransition($booking->status, BookingStatus::Cancelled);
        }

        $outcome = $this->preview($booking);

        $returnCancelled = false;

        DB::transaction(function () use ($booking, $by, $reason, $actor, &$returnCancelled): void {
            $booking->forceFill([
                'cancelled_at' => now(),
                'cancelled_by_type' => $by,
                'cancellation_reason' => $reason,
            ])->save();

            $this->transition->handle($booking, BookingStatus::Cancelled, $actor, $reason);

            // Cancelling the outward journey cancels its return too.
            $return = $booking->returnLeg()->first();
            if ($return !== null && $return->status->canTransitionTo(BookingStatus::Cancelled)) {
                $return->forceFill(['cancelled_at' => now(), 'cancelled_by_type' => $by, 'cancellation_reason' => $reason])->save();
                $this->transition->handle($return, BookingStatus::Cancelled, $actor, "Outward booking {$booking->reference} cancelled");
                $returnCancelled = true;
            }
        });

        $booking->refresh();
        event(new BookingCancelled($booking));

        if ($returnCancelled && ($return = $booking->returnLeg()->first()) !== null) {
            event(new BookingCancelled($return));
        }

        $amount = $refundOverridePence ?? $outcome->refundPence;
        $autoRefund = $by === CancelledBy::Customer && ! $this->settings->refunds_need_approval;

        if ($amount > 0 && ($refundNow || $autoRefund)) {
            $this->refunds->handle($booking, $amount, 'Cancellation: '.$outcome->summary(), $actor);
        }

        return $outcome;
    }
}
