<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Operations\Events\DriverPresenceUpdated;
use App\Domain\Operations\Support\DriverPresence;
use App\Filament\Pages\OperationsCentre;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
});

function trackedDriver(): Driver
{
    $user = User::query()->create(['name' => 'Rory Kerr', 'email' => 'rory@test.local', 'password' => 'secret-password', 'is_active' => true]);
    $user->assignRole(Role::Driver->value);
    $vehicle = Vehicle::query()->create([
        'vehicle_type_id' => VehicleType::query()->where('code', 'saloon')->value('id'),
        'make' => 'Toyota', 'model' => 'Prius', 'colour' => 'White', 'registration' => 'SN21 OPS',
        'passengers' => 3, 'luggage' => 2, 'status' => VehicleStatus::Active,
    ]);

    return Driver::query()->create([
        'user_id' => $user->id, 'first_name' => 'Rory', 'last_name' => 'Kerr', 'email' => 'rory@test.local', 'phone' => '+44 7700 900104',
        'vehicle_id' => $vehicle->id, 'status' => DriverStatus::Active,
    ]);
}

it('keeps the driver\'s latest position and pushes it to the operations centre', function (): void {
    Event::fake([DriverPresenceUpdated::class]);
    $driver = trackedDriver();
    Sanctum::actingAs($driver->user, ['driver']);

    $this->postJson('/api/v1/driver/location', ['latitude' => 55.9486, 'longitude' => -3.3600, 'heading' => 90, 'speed' => 13.4, 'availability' => 'available'])
        ->assertOk()
        ->assertJsonPath('state', 'available');

    $snapshot = app(DriverPresence::class)->get($driver->id);
    expect($snapshot['position']['lat'])->toBe(55.9486)
        ->and($snapshot['position']['speed_mph'])->toBe(30)
        ->and($snapshot['vehicle'])->toContain('SN21 OPS');

    Event::assertDispatched(DriverPresenceUpdated::class, fn (DriverPresenceUpdated $e): bool => $e->snapshot['driver_id'] === $driver->id
        && $e->broadcastOn()->name === 'private-operations');

    $this->postJson('/api/v1/driver/location', ['latitude' => 55.95, 'longitude' => -3.2, 'availability' => 'break'])->assertJsonPath('state', 'break');
    $this->postJson('/api/v1/driver/location', ['latitude' => 95, 'longitude' => -3.2])->assertUnprocessable();
});

it('lists every active driver on the operations centre, with or without the app', function (): void {
    Event::fake([DriverPresenceUpdated::class]);
    $driver = trackedDriver();
    app(DriverPresence::class)->update($driver, ['latitude' => 56.0, 'longitude' => -3.5]);

    $this->actingAs(staff(Role::OperationsManager));
    $snapshot = (new OperationsCentre())->snapshot();

    expect($snapshot)->toHaveCount(1)
        ->and($snapshot[0]['state'])->toBe('available')
        ->and($snapshot[0]['position']['lng'])->toBe(-3.5);

    $this->get('/admin/operations')->assertOk()->assertSee('Operations centre');
});

it('keeps the operations channel to dispatch staff', function (): void {
    $this->actingAs(staff(Role::SalesExecutive));
    expect(OperationsCentre::canAccess())->toBeFalse();
});
