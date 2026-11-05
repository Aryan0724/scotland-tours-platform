<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Booking\Actions\AssignDriver;
use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Actions\TransitionBooking;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Content\Enums\PageTemplate;
use App\Domain\Content\Models\Page;
use App\Domain\Crm\Actions\CaptureLead;
use App\Domain\Crm\Enums\LeadService;
use App\Domain\Crm\Enums\LeadSource;
use App\Domain\Crm\Models\Lead;
use App\Domain\Fleet\Enums\DocumentType;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Partner\Enums\PartnerRateType;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Enums\PartnerType;
use App\Domain\Partner\Enums\PaymentTerms;
use App\Domain\Partner\Models\Partner;
use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Engine\ServiceType;
use App\Models\User;
use App\Support\Auth\Role;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Sample data for local development and demos: one staff account per role, drivers with
 * documents and shifts, vehicles, partners, bookings across the whole status flow, leads
 * and a landing page. Every account's password is "password". Never run in production.
 *
 * Bookings are created through the real CreateBooking action, so they are priced by the
 * engine exactly as a website booking would be. No emails or SMS are sent while seeding.
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder refuses to run in production.');

            return;
        }

        Notification::fake();

        $staff = $this->staff();
        [$drivers, $vehicles] = $this->fleet($staff['super_admin']);
        $partners = $this->partners();
        $this->bookings($staff['booking_agent'], $drivers, $partners);
        $this->leads();
        $this->content();

        $this->command?->info('Demo data ready. Staff sign in at /admin with e.g. ops@example.com / password.');
    }

    /** @return array<string, User> */
    private function staff(): array
    {
        $people = [
            'super_admin' => ['Demo Owner', 'owner.demo@example.com'],
            'operations_manager' => ['Fiona Ops', 'ops@example.com'],
            'booking_agent' => ['Callum Bookings', 'agent@example.com'],
            'sales_executive' => ['Isla Sales', 'sales@example.com'],
            'support_staff' => ['Rory Support', 'support@example.com'],
        ];

        $users = [];
        foreach ($people as $role => [$name, $email]) {
            $user = User::query()->firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'is_active' => true]);
            $user->syncRoles([$role]);
            $users[$role] = $user;
        }

        return $users;
    }

    /** @return array{0: list<Driver>, 1: list<Vehicle>} */
    private function fleet(User $verifier): array
    {
        $types = VehicleType::query()->pluck('id', 'code');

        $fleet = [
            // first, last, phone, vehicle [type, make, model, colour, reg, year, pax, cases], licence expiry in days
            ['Alasdair', 'MacLeod', '+44 7700 900101', ['executive', 'Mercedes-Benz', 'S-Class', 'Black', 'SF73 STA', 2023, 3, 2], 300],
            ['Morag', 'Campbell', '+44 7700 900102', ['saloon', 'Mercedes-Benz', 'E-Class', 'Obsidian black', 'SG22 TRS', 2022, 3, 2], 200],
            ['Hamish', 'Stewart', '+44 7700 900103', ['mpv', 'Mercedes-Benz', 'V-Class', 'Graphite grey', 'SK72 VCL', 2022, 7, 7], 21], // expiring soon
            ['Eilidh', 'Fraser', '+44 7700 900104', ['minibus', 'Mercedes-Benz', 'Sprinter', 'Silver', 'SN21 MBS', 2021, 16, 16], 400],
        ];

        $drivers = [];
        $vehicles = [];
        foreach ($fleet as [$first, $last, $phone, [$type, $make, $model, $colour, $reg, $year, $pax, $cases], $licenceDays]) {
            $vehicle = Vehicle::query()->firstOrCreate(['registration' => $reg], [
                'vehicle_type_id' => $types[$type], 'make' => $make, 'model' => $model, 'colour' => $colour,
                'year' => $year, 'passengers' => $pax, 'luggage' => $cases, 'status' => VehicleStatus::Active,
            ]);

            $email = strtolower("{$first}.{$last}@drivers.example.com");
            $user = User::query()->firstOrCreate(['email' => $email], ['name' => "{$first} {$last}", 'password' => 'password', 'is_active' => true]);
            $user->syncRoles([Role::Driver->value]);

            $driver = Driver::query()->firstOrCreate(['email' => $email], [
                'user_id' => $user->id, 'first_name' => $first, 'last_name' => $last, 'phone' => $phone,
                'phv_badge_number' => 'PHD'.random_int(10000, 99999), 'licensing_authority' => 'City of Edinburgh Council',
                'vehicle_id' => $vehicle->id, 'status' => DriverStatus::Active, 'joined_on' => now()->subYears(2)->toDateString(),
            ]);

            if ($driver->wasRecentlyCreated) {
                foreach ([[DocumentType::PhvDriverLicence, $licenceDays], [DocumentType::DrivingLicence, 1500]] as [$docType, $days]) {
                    $driver->documents()->create(['type' => $docType, 'reference_number' => strtoupper(substr($docType->value, 0, 3)).random_int(100000, 999999),
                        'issued_on' => now()->subYear()->toDateString(), 'expires_on' => now()->addDays($days)->toDateString(), 'verified_by' => $verifier->id, 'verified_at' => now()]);
                }
                foreach ([[DocumentType::PhvVehicleLicence, 250], [DocumentType::Insurance, 180], [DocumentType::Mot, 120]] as [$docType, $days]) {
                    $vehicle->documents()->create(['type' => $docType, 'reference_number' => 'V'.random_int(100000, 999999),
                        'issued_on' => now()->subMonths(6)->toDateString(), 'expires_on' => now()->addDays($days)->toDateString(), 'verified_by' => $verifier->id, 'verified_at' => now()]);
                }
                foreach (range(1, 7) as $day) {
                    $driver->shifts()->create(['day_of_week' => $day, 'starts_at' => '05:00', 'ends_at' => '23:00']);
                }
            }

            $drivers[] = $driver;
            $vehicles[] = $vehicle;
        }

        return [$drivers, $vehicles];
    }

    /** @return array<string, Partner> */
    private function partners(): array
    {
        $balmoral = Partner::query()->firstOrCreate(['company_name' => 'The Balmoral (demo)'], [
            'type' => PartnerType::Hotel, 'contact_name' => 'Concierge desk', 'email' => 'concierge.demo@example.com', 'phone' => '+44 131 000 0000',
            'pickup_location_id' => Location::query()->where('slug', 'the-balmoral')->value('id'),
            'rate_type' => PartnerRateType::Discount, 'discount_bps' => 1000,
            'payment_terms' => PaymentTerms::MonthlyInvoice, 'payment_terms_days' => 30, 'status' => PartnerStatus::Active,
        ]);
        $balmoral->commissionRules()->firstOrCreate(['route_id' => null, 'service_type' => null], ['kind' => AdjustmentKind::Percent, 'value' => 1000]);

        $agent = Partner::query()->firstOrCreate(['company_name' => 'Highland Trails Travel (demo)'], [
            'type' => PartnerType::TravelAgent, 'contact_name' => 'Kirsty Ross', 'email' => 'bookings.demo@example.com',
            'rate_type' => PartnerRateType::None, 'payment_terms' => PaymentTerms::CardPerBooking, 'status' => PartnerStatus::Active,
        ]);
        $agent->commissionRules()->firstOrCreate(['route_id' => null, 'service_type' => null], ['kind' => AdjustmentKind::Fixed, 'value' => 500]);

        return ['balmoral' => $balmoral, 'agent' => $agent];
    }

    /**
     * @param  list<Driver>  $drivers
     * @param  array<string, Partner>  $partners
     */
    private function bookings(User $agent, array $drivers, array $partners): void
    {
        if (Booking::query()->exists()) {
            return; // only seed bookings into an empty system
        }

        $edi = Location::query()->where('slug', 'edinburgh-airport')->value('id');
        $gla = Location::query()->where('slug', 'glasgow-airport')->value('id');
        $balmoral = Location::query()->where('slug', 'the-balmoral')->value('id');
        $oldCourse = Location::query()->where('slug', 'old-course-hotel')->value('id');
        $types = VehicleType::query()->pluck('id', 'code');
        $city = ['address' => '12 Royal Terrace, Edinburgh', 'postcode' => 'EH7 5AB', 'latitude' => 55.9571, 'longitude' => -3.1784];

        $customers = [
            ['Sarah Mitchell', 'sarah.mitchell@example.com', '+44 7700 900201'],
            ['James Carter', 'james.carter@example.com', '+1 202 555 0143'],
            ['Anna Schmidt', 'anna.schmidt@example.com', '+49 151 00000000'],
            ['Priya Nair', 'priya.nair@example.com', '+44 7700 900204'],
            ['Tom Walsh', 'tom.walsh@example.com', '+353 85 000 0000'],
        ];

        $plan = [
            // [customer, from, to, car, hours from now, payment, partner, then]
            [0, ['location_id' => $edi], $city, 'saloon', 5, PaymentMethod::PayDriver, null, 'unassigned'],
            [1, ['location_id' => $edi], ['location_id' => $oldCourse], 'executive', 8, PaymentMethod::Invoice, null, 'assigned'],
            [2, ['location_id' => $balmoral], ['location_id' => $edi], 'mpv', 26, PaymentMethod::Invoice, 'balmoral', 'accepted'],
            [3, ['location_id' => $gla], ['location_id' => $balmoral], 'saloon', 50, PaymentMethod::PayDriver, null, 'unassigned'],
            [4, ['location_id' => $edi], $city, 'minibus', 72, PaymentMethod::PayDriver, 'agent', 'unassigned'],
            [0, ['location_id' => $edi], $city, 'saloon', -48, PaymentMethod::PayDriver, null, 'completed'],
            [2, ['location_id' => $balmoral], ['location_id' => $edi], 'executive', -30, PaymentMethod::Invoice, 'balmoral', 'completed'],
        ];

        $create = app(CreateBooking::class);
        $assign = app(AssignDriver::class);
        $transition = app(TransitionBooking::class);

        foreach ($plan as $i => [$c, $from, $to, $car, $hours, $payment, $partner, $then]) {
            [$name, $email, $phone] = $customers[$c];
            // Past trips are booked as if a week earlier, then walked through to completion.
            $pickupAt = CarbonImmutable::now()->addHours($hours)->setMinute(($i * 10) % 60)->setSecond(0);
            if ($hours < 0) {
                $this->travelBack($pickupAt->subDays(7));
            }

            try {
                $booking = $create->handle(new BookingData(
                    journey: new JourneyData(
                        service: ServiceType::Transfer, vehicleTypeId: (int) $types[$car], pickup: $from, dropoff: $to, pickupAt: $pickupAt,
                        passengers: 2, luggage: 2, partnerId: $partner ? $partners[$partner]->id : null,
                        flightNumber: isset($from['location_id']) && in_array($from['location_id'], [$edi, $gla], true) ? 'BA1442' : null,
                    ),
                    customer: new CustomerData($name, $email, $phone),
                    source: $partner ? BookingSource::PartnerStaff : BookingSource::Phone,
                    paymentMethod: $payment,
                ), $agent);
            } catch (BookingRuleViolation|UnquotableJourney $e) {
                $this->command?->warn("Skipped a demo booking: {$e->getMessage()}");

                continue;
            } finally {
                $this->travelBack(null);
            }

            if ($then === 'unassigned') {
                continue;
            }

            $driver = $drivers[$i % count($drivers)];
            if ($booking->vehicleType?->code === 'minibus' || $car === 'minibus') {
                $driver = $drivers[3];
            }

            try {
                $assign->handle($booking, $driver, $agent);
                $booking->refresh();
                if (in_array($then, ['accepted', 'completed'], true)) {
                    $transition->handle($booking, BookingStatus::Accepted, $driver);
                }
                if ($then === 'completed') {
                    foreach ([BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress, BookingStatus::Completed] as $step) {
                        $booking = $transition->handle($booking->refresh(), $step, $driver);
                    }
                }
            } catch (BookingRuleViolation $e) {
                $this->command?->warn("Demo booking {$booking->reference} left as is: {$e->getMessage()}");
            }
        }
    }

    private function travelBack(?CarbonImmutable $to): void
    {
        Carbon::setTestNow($to);
        CarbonImmutable::setTestNow($to);
    }

    private function leads(): void
    {
        if (Lead::query()->exists()) {
            return;
        }

        $capture = app(CaptureLead::class);
        $capture->handle([
            'name' => 'Claire Robertson', 'email' => 'claire.wedding@example.com', 'phone' => '+44 7700 900301',
            'service' => LeadService::Wedding, 'source' => LeadSource::Website, 'travel_date' => now()->addMonths(5)->toDateString(), 'passengers' => 40,
            'message' => 'Wedding at Gleneagles in June. We need guest shuttles from Edinburgh city centre and a car for the bride.',
            'estimated_value_pence' => 180000,
        ]);
        $capture->handle([
            'name' => 'Daniel Okafor', 'email' => 'daniel.okafor@example.com', 'company' => 'Northwind Energy (demo)',
            'service' => LeadService::Corporate, 'source' => LeadSource::GoogleAds, 'campaign' => 'corporate-chauffeur',
            'message' => 'Looking for an account for regular airport runs for our Aberdeen team, about 20 trips a month.',
            'estimated_value_pence' => 300000,
        ]);
        $capture->handle([
            'name' => 'Mei Chen', 'email' => 'mei.chen@example.com', 'service' => LeadService::Tour, 'source' => LeadSource::Website,
            'travel_date' => now()->addWeeks(6)->toDateString(), 'passengers' => 4,
            'message' => 'Private full-day tour to Loch Ness and Glencoe for four adults, starting from our Edinburgh hotel.',
            'estimated_value_pence' => 65000,
        ]);
    }

    private function content(): void
    {
        $route = TransferRoute::query()->where('slug', 'edinburgh-airport-to-edinburgh-city-centre')->first();

        Page::query()->firstOrCreate(['slug' => 'edinburgh-airport-transfers'], [
            'template' => PageTemplate::Airport,
            'title' => 'Edinburgh Airport transfers',
            'heading' => 'Edinburgh Airport transfers with a local driver',
            'meta_title' => 'Edinburgh Airport Transfers | Fixed Prices | Scotland Tours',
            'meta_description' => 'Pre-booked Edinburgh Airport taxis and chauffeur cars at fixed prices. Flight tracking, 60 minutes free waiting and meet and greet.',
            'body' => '<p>Your driver tracks your flight and meets you in the arrivals hall. Prices are fixed when you book, with no extra charge for flight delays.</p>',
            'route_id' => $route?->id,
            'location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id'),
            'faqs' => [
                ['question' => 'Where will my driver meet me?', 'answer' => 'In the arrivals hall, holding a name board, opposite the exit from baggage reclaim.'],
                ['question' => 'What if my flight is late?', 'answer' => 'We track your flight and adjust the pick-up time at no extra cost.'],
            ],
            'is_published' => true,
        ]);
    }
}
