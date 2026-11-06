<?php

declare(strict_types=1);

namespace App\Domain\Payments\Actions;

use App\Domain\Booking\Actions\TransitionBooking;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Events\BookingPaid;
use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Records a confirmed payment from the gateway webhook and confirms the booking.
 * Idempotent: the provider may send the same event more than once.
 */
final readonly class RecordPayment
{
    public function __construct(private TransitionBooking $transition)
    {
    }

    public function handle(Booking $booking, string $providerReference, int $amountPence, ?string $method): Payment
    {
        return DB::transaction(function () use ($booking, $providerReference, $amountPence, $method): Payment {
            $existing = Payment::query()->where('provider', 'stripe')->where('provider_reference', $providerReference)->first();
            if ($existing !== null && $existing->status === PaymentRecordStatus::Succeeded) {
                return $existing;
            }

            // A payment link is recorded as pending when sent; the confirmed payment completes it.
            $payment = $existing ?? $booking->payments()
                ->where('kind', PaymentKind::Charge)
                ->where('status', PaymentRecordStatus::Pending)
                ->where('method', 'payment_link')
                ->first() ?? new Payment(['booking_id' => $booking->id, 'kind' => PaymentKind::Charge, 'provider' => 'stripe']);

            $payment->fill([
                'provider_reference' => $providerReference,
                'method' => $payment->method ?? $method,
                'amount_pence' => $amountPence,
                'status' => PaymentRecordStatus::Succeeded,
            ])->save();

            $wasPaid = $booking->payment_status === PaymentStatus::Paid;
            $paid = $booking->paid_pence + $amountPence;
            $booking->forceFill([
                'paid_pence' => $paid,
                'payment_status' => $paid >= $booking->total_pence ? PaymentStatus::Paid : PaymentStatus::Unpaid,
            ])->save();

            if (! $wasPaid && $paid >= $booking->total_pence) {
                DB::afterCommit(fn () => event(new BookingPaid($booking->refresh())));
            }

            if ($booking->status === BookingStatus::Pending && $paid >= $booking->total_pence) {
                $this->transition->handle($booking, BookingStatus::Confirmed, null, 'Payment received');

                $return = $booking->returnLeg;
                if ($return !== null && $return->status === BookingStatus::Pending) {
                    $this->transition->handle($return, BookingStatus::Confirmed, null, 'Paid with outward booking');
                }
            }

            return $payment;
        });
    }
}
