<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Booking\Actions\CancelBooking;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\CancelledBy;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Enums\QuotationStatus;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Pricing\Models\PromoCode;
use App\Domain\Pricing\Models\PromoRedemption;
use Illuminate\Console\Command;

/**
 * Hourly housekeeping: cancels online bookings whose card payment was never completed,
 * and marks out-of-date quotations as expired.
 */
final class ReleaseAbandonedBookings extends Command
{
    protected $signature = 'bookings:release-abandoned {--after=120 : Minutes before an unpaid online booking is released}';

    protected $description = 'Cancel abandoned unpaid online bookings and expire old quotations';

    public function handle(CancelBooking $cancel): int
    {
        $released = 0;

        Booking::query()
            ->where('status', BookingStatus::Pending)
            ->where('payment_status', PaymentStatus::Unpaid)
            ->whereIn('source', [BookingSource::Website, BookingSource::App, BookingSource::PartnerLink])
            ->whereNull('return_of_id')
            ->where('created_at', '<', now()->subMinutes((int) $this->option('after')))
            ->each(function (Booking $booking) use ($cancel, &$released): void {
                $cancel->handle($booking, CancelledBy::Staff, 'Payment not completed');

                // An unpaid booking should not use up a limited promo code.
                if ($booking->promo_code_id !== null) {
                    PromoRedemption::query()->where('booking_id', $booking->id)->delete();
                    PromoCode::query()->whereKey($booking->promo_code_id)->where('times_used', '>', 0)->decrement('times_used');
                }
                $released++;
            });

        $expired = Quotation::query()
            ->whereIn('status', [QuotationStatus::Draft, QuotationStatus::Sent])
            ->whereDate('valid_until', '<', now())
            ->update(['status' => QuotationStatus::Expired]);

        $this->info("Released {$released} bookings, expired {$expired} quotations.");

        return self::SUCCESS;
    }
}
