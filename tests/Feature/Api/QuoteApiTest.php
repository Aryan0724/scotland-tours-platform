<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;

use function Tests\Feature\seedPlatform;

beforeEach(fn () => seedPlatform());

it('prices every car for an airport to city transfer, cheapest first', function (): void {
    $response = $this->postJson('/api/v1/quotes', [
        'pickup' => ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
        'dropoff' => ['address' => '12 Royal Terrace, Edinburgh', 'postcode' => 'EH7 5AB', 'latitude' => 55.9571, 'longitude' => -3.1784],
        'pickup_at' => now()->addDays(3)->setTime(14, 30)->toIso8601String(),
        'passengers' => 2,
    ]);

    $response->assertOk();
    $quotes = $response->json('quotes');
    expect($quotes)->not->toBeEmpty()
        ->and($quotes[0]['vehicle_type']['code'])->toBe('saloon')
        ->and($quotes[0]['total']['pence'])->toBe(3500);
});

it('applies the night surcharge and a promo code', function (): void {
    $response = $this->postJson('/api/v1/quotes', [
        'pickup' => ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
        'dropoff' => ['address' => 'Princes Street, Edinburgh', 'postcode' => 'EH2 2EQ', 'latitude' => 55.9533, 'longitude' => -3.1893],
        'pickup_at' => now()->addDays(3)->setTime(23, 30)->toIso8601String(),
        'passengers' => 2,
        'vehicle_type_id' => VehicleType::query()->where('code', 'saloon')->value('id'),
        'extras' => ['child_seat' => 1],
        'promo_code' => 'WELCOME10',
    ]);

    // £35 + 20% night (£7) + child seat £5 = £47, less 10% = £42.30 (admin guide example).
    $response->assertOk()->assertJsonPath('quotes.0.total.pence', 4230);
});

it('hides cars that are too small for the group', function (): void {
    $response = $this->postJson('/api/v1/quotes', [
        'pickup' => ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
        'dropoff' => ['address' => 'Princes Street, Edinburgh', 'latitude' => 55.9533, 'longitude' => -3.1893],
        'pickup_at' => now()->addDays(3)->setTime(12, 0)->toIso8601String(),
        'passengers' => 6,
    ]);

    $codes = array_column(array_column($response->json('quotes'), 'vehicle_type'), 'code');
    expect($codes)->not->toContain('saloon')->and($codes)->toContain('mpv');
});

it('rejects a pick-up in the past', function (): void {
    $this->postJson('/api/v1/quotes', [
        'pickup' => ['location_id' => Location::query()->value('id')],
        'dropoff' => ['address' => 'Somewhere', 'latitude' => 55.95, 'longitude' => -3.19],
        'pickup_at' => now()->subDay()->toIso8601String(),
        'passengers' => 2,
    ])->assertUnprocessable()->assertJsonValidationErrors('pickup_at');
});
