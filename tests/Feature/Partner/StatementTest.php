<?php

declare(strict_types=1);

use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Partner\Actions\GeneratePartnerStatement;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Enums\PaymentTerms;
use App\Domain\Partner\Models\Partner;
use App\Domain\Pricing\Engine\ServiceType;
use App\Models\User;
use App\Support\Auth\Role;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
});

function completedPartnerTrip(Partner $partner, PaymentMethod $method, int $paidPence): Booking
{
    $booking = app(CreateBooking::class)->handle(new BookingData(
        journey: new JourneyData(
            service: ServiceType::Transfer,
            vehicleTypeId: (int) VehicleType::query()->where('code', 'saloon')->value('id'),
            pickup: ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
            dropoff: ['address' => 'Princes Street, Edinburgh', 'postcode' => 'EH2 2EQ', 'latitude' => 55.9533, 'longitude' => -3.1893],
            pickupAt: CarbonImmutable::now()->addDay()->setTime(12, 0),
            passengers: 2,
        ),
        customer: new CustomerData('Guest '.$method->value, $method->value.'@example.com', '+44 7400 123456'),
        source: BookingSource::Phone,
        paymentMethod: $method,
    ), User::query()->where('email', 'booking_agent@test.local')->first() ?? staff(Role::BookingAgent));

    $booking->forceFill([
        'partner_id' => $partner->id,
        'status' => BookingStatus::Completed,
        'completed_at' => now(),
        'paid_pence' => $paidPence,
    ])->save();

    return $booking;
}

it('invoices a partner only for trips that are still unpaid', function (): void {
    $partner = Partner::query()->forceCreate([
        'type' => 'hotel',
        'company_name' => 'Test Hotel',
        'status' => PartnerStatus::Active,
        'payment_terms' => PaymentTerms::MonthlyInvoice,
    ]);

    $cash = completedPartnerTrip($partner, PaymentMethod::PayDriver, 0);
    $cash->forceFill(['paid_pence' => $cash->total_pence])->save(); // collected by the driver
    $invoiced = completedPartnerTrip($partner, PaymentMethod::Invoice, 0);

    $statement = app(GeneratePartnerStatement::class)->handle($partner, CarbonImmutable::now());

    expect($statement->bookings_count)->toBe(2)
        ->and($statement->bookings_value_pence)->toBe($cash->total_pence + $invoiced->total_pence)
        ->and($statement->invoice_total_pence)->toBe($invoiced->total_pence);
});
