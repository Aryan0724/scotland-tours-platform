<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Approved changes to time, addresses, passengers or vehicle. */
final class BookingChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Booking $booking,
        /** @var array<string, mixed> */
        public array $changes = [],
    ) {
    }
}
