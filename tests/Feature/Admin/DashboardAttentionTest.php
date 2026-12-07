<?php

declare(strict_types=1);

use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Customer\Models\Customer;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Widgets\OperationsOverview;
use App\Support\Auth\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
    Filament::setCurrentPanel('admin');
});

it('surfaces failed payments and tickets to answer for a manager', function (): void {
    $this->actingAs(staff(Role::OperationsManager), 'web');

    Livewire::test(OperationsOverview::class)
        ->assertSee('Failed payments')
        ->assertSee('Change requests')
        ->assertSee('Tickets to answer');
});

it('hides the finance and helpdesk stats from a role without those permissions', function (): void {
    // The sales executive has dashboard access but neither financial reports nor the helpdesk.
    $this->actingAs(staff(Role::SalesExecutive), 'web');

    Livewire::test(OperationsOverview::class)
        ->assertDontSee('Failed payments')
        ->assertDontSee('Change requests')
        ->assertDontSee('Tickets to answer');
});

it('confirms a pending booking from ViewBooking without strict missing-attribute errors', function (): void {
    $this->actingAs(staff(Role::OperationsManager), 'web');
    $customer = Customer::query()->create(['name' => 'Test Guest', 'email' => 'guest@example.com', 'phone' => '+44 7700 900001']);
    $pickup = Location::query()->where('slug', 'edinburgh-airport')->firstOrFail();
    $vehicle = VehicleType::query()->firstOrFail();

    $booking = Booking::query()->forceCreate([
        'reference' => 'ST-26-TEST01',
        'customer_id' => $customer->id,
        'service_type' => 'transfer',
        'vehicle_type_id' => $vehicle->id,
        'pickup_at' => now()->addDays(3),
        'pickup_location_id' => $pickup->id,
        'pickup_address' => $pickup->address,
        'dropoff_address' => '24 Charlotte Square, Edinburgh',
        'passengers' => 2,
        'luggage' => 2,
        'status' => BookingStatus::Pending,
        'payment_status' => PaymentStatus::Unpaid,
        'payment_method' => PaymentMethod::Card,
        'source' => BookingSource::Website,
        'quote_snapshot' => ['lines' => [], 'total_pence' => 3500],
        'quoted_total_pence' => 3500,
        'total_pence' => 3500,
    ]);

    Livewire::test(ViewBooking::class, ['record' => $booking->id])
        ->callAction('confirm')
        ->assertHasNoErrors();

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed);
});
