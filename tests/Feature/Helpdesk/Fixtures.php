<?php

declare(strict_types=1);

namespace Tests\Feature\Helpdesk;

use App\Domain\Booking\Actions\AssignDriver;
use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\PaymentMethod;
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

use function Tests\Feature\staff;

/* Shared set-up for the chat and ticket tests: a driver, a booking given to them, and an app account for its customer. */

function hdDriver(string $email = 'morag@test.local', string $first = 'Morag'): Driver
{
    $user = User::query()->create(['name' => "{$first} Campbell", 'email' => $email, 'password' => 'secret-password', 'is_active' => true]);
    $user->assignRole(Role::Driver->value);

    $vehicle = Vehicle::query()->create([
        'vehicle_type_id' => VehicleType::query()->where('code', 'saloon')->value('id'),
        'make' => 'Mercedes-Benz', 'model' => 'E-Class', 'colour' => 'Black', 'registration' => 'SG'.strtoupper(substr(md5($email), 0, 4)).' C',
        'passengers' => 3, 'luggage' => 2, 'status' => VehicleStatus::Active,
    ]);

    $driver = Driver::query()->create([
        'user_id' => $user->id, 'first_name' => $first, 'last_name' => 'Campbell', 'email' => $email, 'phone' => '+44 7700 900'.sprintf('%03d', hexdec(substr(md5($email), 0, 3)) % 1000),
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

function hdJob(?Driver $driver, string $email = 'james@example.com'): Booking
{
    $agent = User::query()->where('email', Role::BookingAgent->value.'@test.local')->first() ?? staff(Role::BookingAgent);
    $booking = app(CreateBooking::class)->handle(new BookingData(
        journey: new JourneyData(
            service: ServiceType::Transfer,
            vehicleTypeId: (int) VehicleType::query()->where('code', 'saloon')->value('id'),
            pickup: ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
            dropoff: ['address' => 'Princes Street, Edinburgh', 'postcode' => 'EH2 2EQ', 'latitude' => 55.9533, 'longitude' => -3.1893],
            pickupAt: CarbonImmutable::now()->addDay()->setTime(12, 0),
            passengers: 2,
        ),
        customer: new CustomerData('James Carter', $email, '+1 202 555 '.sprintf('%04d', hexdec(substr(md5($email), 0, 4)) % 10000)),
        source: BookingSource::Phone,
        paymentMethod: PaymentMethod::PayDriver,
    ), $agent);

    if ($driver !== null) {
        app(AssignDriver::class)->handle($booking, $driver, $agent);
    }

    return $booking->refresh();
}

/** Gives the booking's customer a verified app account. */
function hdCustomerAccount(Booking $booking): User
{
    $customer = $booking->customer;
    $user = User::query()->create(['name' => $customer->name, 'email' => $customer->email, 'password' => 'secret-password', 'is_active' => true]);
    $user->assignRole(Role::Customer->value);
    $user->forceFill(['email_verified_at' => now()])->save();
    $customer->forceFill(['user_id' => $user->id])->save();

    return $user;
}
