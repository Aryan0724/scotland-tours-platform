<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** The booking is now paid in full: online, by payment link, or to the driver. */
final class BookingPaid
{
    use Dispatchable, SerializesModels;

    public function __construct(public Booking $booking) {}
}
