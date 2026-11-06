<?php

declare(strict_types=1);

use App\Domain\Booking\Actions\AssignDriver;
use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Actions\TransitionBooking;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Fleet\Actions\ApproveDriverEarning;
use App\Domain\Fleet\Actions\RecordDriverEarning;
use App\Domain\Fleet\Actions\RecordDriverSettlement;
use App\Domain\Fleet\Enums\DocumentType;
use App\Domain\Fleet\Enums\DriverPayModel;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Enums\SettlementMethod;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Support\DriverLedger;
use App\Domain\Payments\Actions\RecordPayment;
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

function paidDriver(DriverPayModel $model, int $rate): Driver
{
    $user = User::query()->create(['name' => 'Ewan Black', 'email' => 'ewan@test.local', 'password' => 'secret-password', 'is_active' => true]);
    $user->assignRole(Role::Driver->value);
    $vehicle = Vehicle::query()->create([
        'vehicle_type_id' => VehicleType::query()->where('code', 'saloon')->value('id'),
        'make' => 'Skoda', 'model' => 'Superb', 'colour' => 'Grey', 'registration' => 'SK24 PAY',
        'passengers' => 3, 'luggage' => 2, 'status' => VehicleStatus::Active,
    ]);
    $driver = Driver::query()->create([
        'user_id' => $user->id, 'first_name' => 'Ewan', 'last_name' => 'Black', 'email' => 'ewan@test.local', 'phone' => '+44 7700 900103',
        'vehicle_id' => $vehicle->id, 'status' => DriverStatus::Active, 'pay_model' => $model, 'pay_rate' => $rate,
    ]);
    foreach ([DocumentType::PhvDriverLicence, DocumentType::DrivingLicence] as $type) {
        $driver->documents()->create(['type' => $type, 'expires_on' => now()->addYear()->toDateString()]);
    }
    foreach ([DocumentType::PhvVehicleLicence, DocumentType::Insurance, DocumentType::Mot] as $type) {
        $vehicle->documents()->create(['type' => $type, 'expires_on' => now()->addYear()->toDateString()]);
    }

    return $driver->refresh();
}

function opsManager(): User
{
    return User::query()->where('email', 'operations_manager@test.local')->first() ?? staff(Role::OperationsManager);
}

function completedTripFor(Driver $driver, PaymentMethod $method = PaymentMethod::PayDriver, array $journey = []): Booking
{
    $agent = opsManager();
    $booking = app(CreateBooking::class)->handle(new BookingData(
        journey: new JourneyData(...array_replace([
            'service' => ServiceType::Transfer,
            'vehicleTypeId' => (int) VehicleType::query()->where('code', 'saloon')->value('id'),
            'pickup' => ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
            'dropoff' => ['address' => 'Princes Street, Edinburgh', 'postcode' => 'EH2 2EQ', 'latitude' => 55.9533, 'longitude' => -3.1893],
            'pickupAt' => CarbonImmutable::now()->addDay()->setTime(12, 0),
            'passengers' => 2,
        ], $journey)),
        customer: new CustomerData('Kirsty Hay', 'kirsty@example.com', '+44 7400 123456'),
        source: BookingSource::Phone,
        paymentMethod: $method,
    ), $agent);

    if ($method === PaymentMethod::Card) {
        app(RecordPayment::class)->handle($booking, 'pi_'.$booking->id, $booking->total_pence, 'card'); // paid online, so confirmed
        $booking->refresh();
    }

    app(AssignDriver::class)->handle($booking, $driver, $agent);
    foreach ([BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress, BookingStatus::Completed] as $to) {
        $booking = app(TransitionBooking::class)->handle($booking->refresh(), $to, $driver);
    }

    return $booking->refresh();
}

it('adds a share of the fare before VAT for approval, and debits the fare the driver collected', function (): void {
    $driver = paidDriver(DriverPayModel::Percentage, 7000); // 70%
    $trip = completedTripFor($driver);
    $net = $trip->total_pence - $trip->tax_pence;
    $ledger = app(DriverLedger::class);

    $earning = $ledger->entryFor($driver, LedgerEntryKind::Earning, $trip);
    $cash = $ledger->entryFor($driver, LedgerEntryKind::CashCollected, $trip);

    expect($earning->amountInt)->toBe(intdiv($net * 7000 + 5000, 10000))
        ->and($earning->confirmed)->toBeFalse()
        ->and($cash->amountInt)->toBe(-$trip->total_pence)
        ->and($cash->confirmed)->toBeTrue()
        ->and($ledger->summary($driver->refresh()))->toBe([
            'balance_pence' => -$trip->total_pence, // holding the customer's cash, earning not yet approved
            'pending_pence' => $earning->amountInt,
            'pending_count' => 1,
        ]);

    // Running the completion listener again does not double up.
    app(RecordDriverEarning::class)->handle($trip);
    expect($ledger->entries($driver)->count())->toBe(2);
});

it('moves an approved earning into the balance and records settlements with a reference', function (): void {
    $driver = paidDriver(DriverPayModel::PerTrip, 2500);
    $trip = completedTripFor($driver, PaymentMethod::Card);
    $manager = opsManager();
    $ledger = app(DriverLedger::class);

    $earning = $ledger->entryFor($driver, LedgerEntryKind::Earning, $trip);
    expect($earning->amountInt)->toBe(2500)
        ->and($ledger->entryFor($driver, LedgerEntryKind::CashCollected, $trip))->toBeNull();

    app(ApproveDriverEarning::class)->handle($driver, $earning, $manager);
    expect($ledger->summary($driver->refresh())['balance_pence'])->toBe(2500)
        ->and($earning->refresh()->meta['approved_by'])->toBe($manager->id);

    app(RecordDriverSettlement::class)->handle($driver, LedgerEntryKind::Payout, 2500, SettlementMethod::BankTransfer, 'FPS 99812', null, $manager);

    expect($ledger->summary($driver->refresh()))->toBe(['balance_pence' => 0, 'pending_pence' => 0, 'pending_count' => 0])
        ->and($ledger->entries($driver)->where('meta->kind', 'payout')->sole()->meta['reference'])->toBe('FPS 99812');
});

it('requires a reference for a payout', function (): void {
    $driver = paidDriver(DriverPayModel::PerTrip, 2500);
    app(RecordDriverSettlement::class)->handle($driver, LedgerEntryKind::Payout, 1000, SettlementMethod::Wire, ' ', null, opsManager());
})->throws(DomainException::class);

it('pays hourly hire by the booked hours', function (): void {
    $driver = paidDriver(DriverPayModel::Hourly, 1800); // £18 an hour
    $trip = completedTripFor($driver, PaymentMethod::Card, ['service' => ServiceType::Hourly, 'dropoff' => null, 'hours' => 4]);

    expect(app(DriverLedger::class)->entryFor($driver, LedgerEntryKind::Earning, $trip)->amountInt)->toBe(7200);
});

it('shows the driver their ledger in the app', function (): void {
    $driver = paidDriver(DriverPayModel::PerTrip, 2500);
    $trip = completedTripFor($driver);
    Sanctum::actingAs($driver->user, ['driver']);

    $this->getJson('/api/v1/driver/earnings')
        ->assertOk()
        ->assertJsonPath('balance_pence', -$trip->total_pence)
        ->assertJsonPath('awaiting_approval_pence', 2500)
        ->assertJsonCount(2, 'entries')
        ->assertJsonPath('entries.0.status', 'awaiting_approval');
});
