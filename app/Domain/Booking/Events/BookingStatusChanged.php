<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Any status change, including driver app updates. */
final class BookingStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public BookingStatus $from,
        public BookingStatus $to,
    ) {
    }
}
