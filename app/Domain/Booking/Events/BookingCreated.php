<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A booking was created from any channel. */
final class BookingCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Booking $booking,
    ) {
    }
}
