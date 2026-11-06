<?php

declare(strict_types=1);

namespace App\Domain\Payments\Actions;

use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Events\BookingPaid;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Pay-the-driver trips: completing the job in the driver app is the driver confirming they took
 * the fare, so record it as a payment collected by that driver. Without this the booking would
 * stay "paid £0.00" for ever and show up as money owed. Safe to run twice.
 */
final readonly class RecordDriverCollection
{
    public function handle(Booking $booking): ?Payment
    {
        if ($booking->payment_method !== PaymentMethod::PayDriver) {
            return null;
        }

        return DB::transaction(function () use ($booking): ?Payment {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $due = $locked->total_pence - $locked->paid_pence;
            if ($due <= 0) {
                return null;
            }

            $payment = Payment::query()->firstOrCreate(
                ['provider' => 'driver', 'provider_reference' => 'collected-'.$locked->id],
                [
                    'booking_id' => $locked->id,
                    'kind' => PaymentKind::Charge,
                    'method' => 'driver_collected',
                    'amount_pence' => $due,
                    'status' => PaymentRecordStatus::Succeeded,
                    'processed_by' => $locked->driver_id ? Driver::query()->whereKey($locked->driver_id)->value('user_id') : null,
                    'meta' => ['driver_id' => $locked->driver_id],
                ],
            );

            if ($payment->wasRecentlyCreated) {
                $locked->forceFill(['paid_pence' => $locked->total_pence, 'payment_status' => PaymentStatus::Paid])->save();
                $booking->setRawAttributes($locked->getAttributes(), true);
                DB::afterCommit(fn () => event(new BookingPaid($locked)));
            }

            return $payment;
        });
    }
}
