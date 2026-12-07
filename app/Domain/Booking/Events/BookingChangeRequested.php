<?php

declare(strict_types=1);

namespace App\Domain\Booking\Events;

use App\Domain\Booking\Models\BookingChangeRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Customer or partner submitted a booking change request for staff review. */
final class BookingChangeRequested
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public BookingChangeRequest $changeRequest,
    ) {}
}
