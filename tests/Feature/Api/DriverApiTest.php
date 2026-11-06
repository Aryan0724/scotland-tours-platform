<?php

declare(strict_types=1);

use App\Domain\Booking\Actions\AssignDriver;
use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Fleet\Enums\DocumentType;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Pricing\Engine\ServiceType;
use App\Models\User;
use App\Support\Auth\Role;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
});

function makeDriver(string $email = 'driver@test.local'): Driver
{
    $user = User::query()->create(['name' => 'Morag Campbell', 'email' => $email, 'password' => 'secret-password', 'is_active' => true]);
    $user->assignRole(Role::Driver->value);

    $vehicle = Vehicle::query()->create([
        'vehicle_type_id' => VehicleType::query()->where('code', 'saloon')->value('id'),
        'make' => 'Mercedes-Benz', 'model' => 'E-Class', 'colour' => 'Black', 'registration' => 'SG'.random_int(10, 99).' TST',
        'passengers' => 3, 'luggage' => 2, 'status' => VehicleStatus::Active,
    ]);

    $driver = Driver::query()->create([
        'user_id' => $user->id, 'first_name' => 'Morag', 'last_name' => 'Campbell', 'email' => $email, 'phone' => '+44 7700 900102',
        'vehicle_id' => $vehicle->id, 'status' => DriverStatus::Active,
    ]);

    foreach ([DocumentType::PhvDriverLicence, DocumentType::DrivingLicence] as $type) {
        $driver->documents()->create(['type' => $type, 'expires_on' => now()->addYear()->toDateString()]);
    }
    foreach ([DocumentType::PhvVehicleLicence, DocumentType::Insurance, DocumentType::Mot] as $type) {
        $vehicle->documents()->create(['type' => $type, 'expires_on' => now()->addYear()->toDateString()]);
    }

    return $driver;
}

function assignedJob(Driver $driver): Booking
{
    $agent = staff(Role::BookingAgent);
    $booking = app(CreateBooking::class)->handle(new BookingData(
        journey: new JourneyData(
            service: ServiceType::Transfer,
            vehicleTypeId: (int) VehicleType::query()->where('code', 'saloon')->value('id'),
            pickup: ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
            dropoff: ['address' => 'Princes Street, Edinburgh', 'postcode' => 'EH2 2EQ', 'latitude' => 55.9533, 'longitude' => -3.1893],
            pickupAt: CarbonImmutable::now()->addDay()->setTime(12, 0),
            passengers: 2,
        ),
        customer: new CustomerData('James Carter', 'james@example.com', '+1 202 555 0143'),
        source: BookingSource::Phone,
        paymentMethod: PaymentMethod::PayDriver,
    ), $agent);

    app(AssignDriver::class)->handle($booking, $driver, $agent);

    return $booking->refresh();
}

it('issues a driver token with the driver ability', function (): void {
    makeDriver();

    $this->postJson('/api/v1/auth/token', ['email' => 'driver@test.local', 'password' => 'secret-password', 'device_name' => 'iPhone'])
        ->assertCreated()
        ->assertJsonPath('abilities', ['driver']);

    $this->postJson('/api/v1/auth/token', ['email' => 'driver@test.local', 'password' => 'wrong', 'device_name' => 'iPhone'])
        ->assertUnprocessable();
});

it('refuses app tokens for staff accounts', function (): void {
    staff(Role::OperationsManager);

    $this->postJson('/api/v1/auth/token', ['email' => 'operations_manager@test.local', 'password' => 'password', 'device_name' => 'x'])
        ->assertUnprocessable();
});

it('walks a job from accepted to completed', function (): void {
    $driver = makeDriver();
    $job = assignedJob($driver);
    Sanctum::actingAs($driver->user, ['driver']);

    $this->getJson('/api/v1/driver/jobs')->assertOk()->assertJsonPath('data.0.reference', $job->reference)->assertJsonPath('data.0.collect_pence', 3500);
    $this->postJson("/api/v1/driver/jobs/{$job->id}/accept")->assertOk();

    foreach (['on_the_way', 'arrived', 'in_progress', 'completed'] as $status) {
        $this->postJson("/api/v1/driver/jobs/{$job->id}/status", ['status' => $status])->assertOk();
    }

    expect($job->refresh()->status)->toBe(BookingStatus::Completed)->and($job->completed_at)->not->toBeNull();

    // Pay-the-driver: completing the job records the fare as collected by the driver.
    expect($job->paid_pence)->toBe($job->total_pence)
        ->and($job->payment_status)->toBe(PaymentStatus::Paid)
        ->and($job->payments()->where('provider', 'driver')->sole())
        ->amount_pence->toBe(3500)
        ->processed_by->toBe($driver->user_id);

    $this->getJson('/api/v1/driver/jobs/history')->assertOk()->assertJsonPath('data.0.collect_pence', 0);
});

it('blocks skipping steps and touching other drivers\' jobs', function (): void {
    $driver = makeDriver();
    $other = makeDriver('other@test.local');
    $job = assignedJob($driver);

    Sanctum::actingAs($driver->user, ['driver']);
    $this->postJson("/api/v1/driver/jobs/{$job->id}/status", ['status' => 'completed'])->assertStatus(409);

    Sanctum::actingAs($other->user, ['driver']);
    $this->postJson("/api/v1/driver/jobs/{$job->id}/accept")->assertNotFound();
});

it('puts a declined job back on the dispatch list', function (): void {
    $driver = makeDriver();
    $job = assignedJob($driver);
    Sanctum::actingAs($driver->user, ['driver']);

    $this->postJson("/api/v1/driver/jobs/{$job->id}/decline", ['reason' => 'Car in the garage'])->assertOk();

    $job->refresh();
    expect($job->status)->toBe(BookingStatus::Confirmed)->and($job->driver_id)->toBeNull();
});

it('keeps customer tokens out of driver routes', function (): void {
    $driver = makeDriver();
    Sanctum::actingAs($driver->user, ['customer']);

    $this->getJson('/api/v1/driver/jobs')->assertForbidden();
});
