<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A booking was paid or approved and now needs a driver. */
final class BookingConfirmed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Booking $booking,
    ) {
    }
}
