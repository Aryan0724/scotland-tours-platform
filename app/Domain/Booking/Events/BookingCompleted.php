<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** The trip finished. Commission, invoice and review request follow. */
final class BookingCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Booking $booking,
    ) {
    }
}
