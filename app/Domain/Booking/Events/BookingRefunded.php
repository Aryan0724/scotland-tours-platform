<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Money was returned to the customer, in full or in part. */
final class BookingRefunded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public int $amountPence,
    ) {
    }
}
