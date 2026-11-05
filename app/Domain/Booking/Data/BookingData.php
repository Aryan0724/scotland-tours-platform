<?php

declare(strict_types=1);

namespace App\Domain\Booking\Data;

use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\PaymentMethod;

/** Everything needed to create a booking, from any channel. */
final readonly class BookingData
{
    /**
     * @param  list<string>  $flags
     * @param  array<string, mixed>  $tracking
     */
    public function __construct(
        public JourneyData $journey,
        public CustomerData $customer,
        public BookingSource $source,
        public PaymentMethod $paymentMethod,
        public ?string $leadPassengerName = null,
        public ?string $leadPassengerPhone = null,
        public ?string $customerNotes = null,
        public ?string $internalNotes = null,
        public array $flags = [],
        public array $tracking = [],
        public ?int $leadId = null,
        public ?int $existingCustomerId = null,
    ) {
    }
}
