<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Enums\LocationType;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Catalog\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starter catalogue: car types and rates, the main airports, stations and hotels, city
 * zones and the most-booked routes. Prices are starting points for the owner to adjust
 * in the admin panel; they match the worked example in the admin guide.
 * Re-running updates these records by code or slug and leaves everything else alone.
 */
final class CatalogueSeeder extends Seeder
{
    /** code => [name, examples, passengers, cases, per mile, minimum, starting fee, per hour, full day] (pence) */
    private const VEHICLES = [
        'saloon' => ['Standard saloon', 'Mercedes E-Class, Skoda Superb or similar', 3, 2, 260, 4000, 0, 4500, null],
        'executive' => ['Executive saloon', 'Mercedes S-Class, BMW 7 Series or similar', 3, 2, 360, 6000, 0, 8500, 61200],
        'mpv' => ['Executive MPV', 'Mercedes V-Class or similar', 7, 7, 390, 7000, 500, 9000, 66000],
        'minibus' => ['Minibus', 'Mercedes Sprinter, 16 seats', 16, 16, 550, 11000, 1000, 11000, 80000],
    ];

    /** slug => [name, lat, lng, radius m, postcode prefixes] */
    private const ZONES = [
        'edinburgh-city-centre' => ['Edinburgh city centre', 55.9533, -3.1883, 3500, ['EH1', 'EH2', 'EH3', 'EH7', 'EH8']],
        'glasgow-city-centre' => ['Glasgow city centre', 55.8609, -4.2514, 3000, ['G1', 'G2', 'G3', 'G4']],
        'st-andrews' => ['St Andrews', 56.3398, -2.7967, 4000, ['KY16']],
        'inverness' => ['Inverness', 57.4778, -4.2247, 5000, ['IV1', 'IV2', 'IV3']],
        'aberdeen-city' => ['Aberdeen city', 57.1497, -2.0943, 5000, ['AB10', 'AB11', 'AB24', 'AB25']],
    ];

    /** slug => [type, name, code, address, postcode, lat, lng, zone slug, free waiting, meeting point] */
    private const LOCATIONS = [
        'edinburgh-airport' => [LocationType::Airport, 'Edinburgh Airport', 'EDI', 'Edinburgh EH12 9DN', 'EH12 9DN', 55.9500, -3.3725, null, 60,
            'Your driver waits in the arrivals hall holding a name board, beside the Costa Coffee opposite the exit from baggage reclaim.'],
        'glasgow-airport' => [LocationType::Airport, 'Glasgow Airport', 'GLA', 'Paisley PA3 2SW', 'PA3 2SW', 55.8719, -4.4331, null, 60,
            'Your driver waits in international arrivals holding a name board, by the WHSmith.'],
        'aberdeen-airport' => [LocationType::Airport, 'Aberdeen Airport', 'ABZ', 'Dyce, Aberdeen AB21 7DU', 'AB21 7DU', 57.2019, -2.1978, null, 60,
            'Your driver waits inside the main terminal arrivals concourse holding a name board.'],
        'inverness-airport' => [LocationType::Airport, 'Inverness Airport', 'INV', 'Inverness IV2 7JB', 'IV2 7JB', 57.5425, -4.0475, null, 60,
            'Your driver waits inside the terminal arrivals hall holding a name board.'],
        'dundee-airport' => [LocationType::Airport, 'Dundee Airport', 'DND', 'Riverside Drive, Dundee DD2 1UH', 'DD2 1UH', 56.4525, -3.0258, null, 60,
            'Your driver waits inside the main terminal arrivals concourse holding a name board.'],
        'edinburgh-waverley' => [LocationType::Station, 'Edinburgh Waverley station', null, 'Edinburgh EH1 1BB', 'EH1 1BB', 55.9520, -3.1890, 'edinburgh-city-centre', 20,
            'Meet at the main ticket hall, under the departure boards.'],
        'glasgow-central' => [LocationType::Station, 'Glasgow Central station', null, 'Gordon Street, Glasgow G1 3SL', 'G1 3SL', 55.8590, -4.2580, 'glasgow-city-centre', 20, null],
        'south-queensferry-cruise' => [LocationType::Destination, 'South Queensferry cruise tender pier', null, 'Hawes Pier, South Queensferry EH30 9TB', 'EH30 9TB', 55.9905, -3.3966, null, 45, null],
        'the-balmoral' => [LocationType::Hotel, 'The Balmoral', null, '1 Princes Street, Edinburgh EH2 2EQ', 'EH2 2EQ', 55.9533, -3.1893, 'edinburgh-city-centre', 15, 'Hotel main entrance on Princes Street.'],
        'old-course-hotel' => [LocationType::Hotel, 'Old Course Hotel', null, 'Old Station Road, St Andrews KY16 9SP', 'KY16 9SP', 56.3436, -2.8106, 'st-andrews', 15, null],
        'gleneagles' => [LocationType::Hotel, 'Gleneagles Hotel', null, 'Auchterarder PH3 1NF', 'PH3 1NF', 56.2836, -3.7515, null, 15, null],
    ];

    /**
     * [name, from (location or zone slug), to, miles, minutes, fares per car type: one way pence]
     */
    private const ROUTES = [
        ['Edinburgh Airport to Edinburgh city centre', 'location:edinburgh-airport', 'zone:edinburgh-city-centre', 8, 26, ['saloon' => 3500, 'executive' => 7800, 'mpv' => 8500, 'minibus' => 12000]],
        ['Edinburgh Airport to St Andrews', 'location:edinburgh-airport', 'zone:st-andrews', 50, 70, ['saloon' => 14500, 'executive' => 19000, 'mpv' => 21000, 'minibus' => 29000]],
        ['Edinburgh Airport to Glasgow city centre', 'location:edinburgh-airport', 'zone:glasgow-city-centre', 38, 50, ['saloon' => 9500, 'executive' => 14000, 'mpv' => 16000, 'minibus' => 22000]],
        ['Edinburgh Airport to Gleneagles', 'location:edinburgh-airport', 'location:gleneagles', 43, 50, ['saloon' => 11500, 'executive' => 16500, 'mpv' => 18000, 'minibus' => 25000]],
        ['Glasgow Airport to Glasgow city centre', 'location:glasgow-airport', 'zone:glasgow-city-centre', 9, 20, ['saloon' => 3000, 'executive' => 6500, 'mpv' => 7500, 'minibus' => 11000]],
        ['Glasgow Airport to Edinburgh city centre', 'location:glasgow-airport', 'zone:edinburgh-city-centre', 45, 60, ['saloon' => 11000, 'executive' => 16000, 'mpv' => 18000, 'minibus' => 25000]],
        ['Edinburgh city centre to South Queensferry cruise pier', 'zone:edinburgh-city-centre', 'location:south-queensferry-cruise', 10, 30, ['saloon' => 4000, 'executive' => 8000, 'mpv' => 9000, 'minibus' => 13000]],
        ['Inverness Airport to Inverness', 'location:inverness-airport', 'zone:inverness', 9, 15, ['saloon' => 3000, 'executive' => 6000, 'mpv' => 7000, 'minibus' => 10000]],
        ['Aberdeen Airport to Aberdeen city', 'location:aberdeen-airport', 'zone:aberdeen-city', 7, 20, ['saloon' => 3000, 'executive' => 6000, 'mpv' => 7000, 'minibus' => 10000]],
        ['Dundee Airport to St Andrews', 'location:dundee-airport', 'zone:st-andrews', 15, 25, ['saloon' => 5500, 'executive' => 9500, 'mpv' => 11000, 'minibus' => 15500]],
    ];

    public function run(): void
    {
        $vehicles = [];
        $sort = 0;
        foreach (self::VEHICLES as $code => [$name, $examples, $pax, $cases, $perMile, $minimum, $start, $perHour, $fullDay]) {
            $type = VehicleType::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'example_models' => $examples,
                'passengers' => $pax,
                'luggage' => $cases,
                'sort_order' => $sort += 10,
                'is_bookable' => true,
            ]);
            $type->rate()->updateOrCreate([], [
                'per_mile_pence' => $perMile,
                'minimum_fare_pence' => $minimum,
                'starting_fee_pence' => $start,
                'per_hour_pence' => $perHour,
                'minimum_hours' => 3,
                'full_day_pence' => $fullDay,
                'full_day_hours' => 8,
            ]);
            $vehicles[$code] = $type->id;
        }

        $zones = [];
        foreach (self::ZONES as $slug => [$name, $lat, $lng, $radius, $prefixes]) {
            $zones[$slug] = Zone::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name, 'latitude' => $lat, 'longitude' => $lng, 'radius_metres' => $radius, 'postcode_prefixes' => $prefixes, 'is_active' => true,
            ])->id;
        }

        $locations = [];
        foreach (self::LOCATIONS as $slug => [$type, $name, $code, $address, $postcode, $lat, $lng, $zone, $wait, $meeting]) {
            $locations[$slug] = Location::query()->updateOrCreate(['slug' => $slug], [
                'type' => $type, 'name' => $name, 'code' => $code, 'address' => $address, 'postcode' => $postcode,
                'latitude' => $lat, 'longitude' => $lng, 'zone_id' => $zone ? $zones[$zone] : null,
                'free_waiting_minutes' => $wait, 'meeting_point' => $meeting, 'is_active' => true, 'show_on_website' => true,
            ])->id;
        }

        $end = static function (string $key) use ($zones, $locations): array {
            [$kind, $slug] = explode(':', $key);

            return $kind === 'zone' ? ['location' => null, 'zone' => $zones[$slug]] : ['location' => $locations[$slug], 'zone' => null];
        };

        foreach (self::ROUTES as $i => [$name, $from, $to, $miles, $minutes, $fares]) {
            $a = $end($from);
            $b = $end($to);
            $route = TransferRoute::query()->updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'pickup_location_id' => $a['location'], 'pickup_zone_id' => $a['zone'],
                'dropoff_location_id' => $b['location'], 'dropoff_zone_id' => $b['zone'],
                'miles' => $miles, 'minutes' => $minutes, 'bidirectional' => true, 'is_active' => true, 'show_on_website' => true, 'sort_order' => $i * 10,
            ]);
            foreach ($fares as $code => $pence) {
                $route->fares()->updateOrCreate(['vehicle_type_id' => $vehicles[$code]], ['one_way_pence' => $pence]);
            }
        }
    }
}
