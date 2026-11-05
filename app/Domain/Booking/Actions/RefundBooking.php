<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Events\BookingRefunded;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Returns money through the payment gateway, in full or in part (admin guide section 5).
 * Card refunds go back against the original online payment; bookings paid in cash or by
 * invoice are recorded as manual refunds for the accounts team.
 */
final readonly class RefundBooking
{
    public function __construct(
        private PaymentGateway $gateway,
        private TransitionBooking $transition,
    ) {
    }

    public function handle(Booking $booking, int $amountPence, string $reason, ?Model $actor = null): Payment
    {
        if ($amountPence <= 0) {
            throw new BookingRuleViolation('Enter a refund amount above £0.');
        }

        if ($amountPence > $booking->refundablePence()) {
            throw BookingRuleViolation::refundTooLarge($booking->refundablePence());
        }

        $charge = $booking->payments()
            ->where('kind', PaymentKind::Charge)
            ->where('status', PaymentRecordStatus::Succeeded)
            ->where('provider', 'stripe')
            ->first();

        $result = $charge?->provider_reference !== null
            ? $this->gateway->refund($booking, $charge->provider_reference, $amountPence, $reason)
            : null;

        if ($result !== null && ! $result->successful) {
            throw new BookingRuleViolation($result->error ?? 'The refund failed at the payment provider.');
        }

        return DB::transaction(function () use ($booking, $amountPence, $reason, $actor, $result): Payment {
            $payment = $booking->payments()->create([
                'kind' => PaymentKind::Refund,
                'provider' => $result !== null ? 'stripe' : 'manual',
                'provider_reference' => $result?->reference,
                'amount_pence' => $amountPence,
                'status' => PaymentRecordStatus::Succeeded,
                'reason' => $reason,
                'processed_by' => $actor instanceof User ? $actor->id : null,
            ]);

            $refunded = $booking->refunded_pence + $amountPence;
            $booking->forceFill([
                'refunded_pence' => $refunded,
                'payment_status' => $refunded >= $booking->paid_pence ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
            ])->save();

            if (in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Completed], true) && $refunded >= $booking->paid_pence) {
                $this->transition->handle($booking, BookingStatus::Refunded, $actor, $reason);
            }

            DB::afterCommit(fn () => event(new BookingRefunded($booking->refresh(), $amountPence)));

            return $payment;
        });
    }
}
