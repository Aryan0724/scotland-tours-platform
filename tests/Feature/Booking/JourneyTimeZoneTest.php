<?php

declare(strict_types=1);

use App\Domain\Booking\Data\JourneyData;

function journeyAt(string $pickupAt): JourneyData
{
    return JourneyData::fromArray([
        'service' => 'transfer', 'vehicle_type_id' => 1,
        'pickup' => ['location_id' => 1], 'dropoff' => ['location_id' => 2],
        'pickup_at' => $pickupAt, 'passengers' => 2, 'luggage' => 1,
    ]);
}

it('reads a time without an offset as UK time', function (): void {
    $j = journeyAt('2026-11-07T10:00');
    expect($j->pickupAt->format('Y-m-d H:i e'))->toBe('2026-11-07 10:00 Europe/London');
});

it('converts a time with an offset to UK time before pricing', function (): void {
    // 10:00 in India is 04:30 in London: a night-rate time, so the conversion must happen.
    expect(journeyAt('2026-11-07T10:00:00+05:30')->pickupAt->format('H:i'))->toBe('04:30')
        ->and(journeyAt('2026-07-07T09:00:00Z')->pickupAt->format('H:i'))->toBe('10:00'); // BST
});
