<?php

declare(strict_types=1);

use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use Illuminate\Support\Facades\Notification;

use function Tests\Feature\seedPlatform;

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
});

function hourlyJourney(array $overrides = []): array
{
    return [
        'service' => 'hourly',
        'pickup' => ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
        'pickup_at' => now()->addDays(4)->setTime(9, 0)->toIso8601String(),
        'hours' => 4,
        'passengers' => 2,
        ...$overrides,
    ];
}

it('quotes hourly hire without a drop-off', function (): void {
    $this->postJson('/api/v1/quotes', hourlyJourney())
        ->assertOk()
        ->assertJsonMissingValidationErrors(['dropoff.address']);
});

it('books hourly hire without a drop-off (website bug: "dropoff.address is required")', function (): void {
    $this->postJson('/api/v1/bookings', hourlyJourney([
        'vehicle_type_id' => VehicleType::query()->where('code', 'saloon')->value('id'),
        'customer' => ['name' => 'Iain Fraser', 'email' => 'iain@example.com', 'phone' => '+44 7400 123456'],
        'payment_method' => 'pay_driver',
        'accept_terms' => true,
    ]))->assertCreated();

    $booking = Booking::query()->sole();
    expect($booking->hours)->toBe(4)->and($booking->dropoff_address)->toBeNull();
});

it('still requires a drop-off for a transfer', function (): void {
    $this->postJson('/api/v1/quotes', hourlyJourney(['service' => 'transfer']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['dropoff']);
});

it('still checks a drop-off address that was sent', function (): void {
    $this->postJson('/api/v1/quotes', hourlyJourney(['service' => 'transfer', 'dropoff' => ['postcode' => 'EH1 1AA']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['dropoff.address']);
});
