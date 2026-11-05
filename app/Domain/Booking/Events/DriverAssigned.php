<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A driver and vehicle were assigned to a booking. */
final class DriverAssigned
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public ?int $previousDriverId = null,
    ) {
    }
}
