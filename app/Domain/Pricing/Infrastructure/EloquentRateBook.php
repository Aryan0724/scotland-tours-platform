<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Infrastructure;

use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleRate;
use App\Domain\Partner\Models\Partner;
use App\Domain\Pricing\Engine\Place;
use App\Domain\Pricing\Engine\RateBook;
use App\Domain\Pricing\Engine\Rules\DistanceRate;
use App\Domain\Pricing\Engine\Rules\ExtraPrice;
use App\Domain\Pricing\Engine\Rules\FixedFare;
use App\Domain\Pricing\Engine\Rules\HourlyRate;
use App\Domain\Pricing\Engine\Rules\PartnerTerms;
use App\Domain\Pricing\Engine\Rules\PromoRule;
use App\Domain\Pricing\Engine\Rules\ReturnPolicy;
use App\Domain\Pricing\Engine\Rules\SurchargeRule;
use App\Domain\Pricing\Engine\Rules\SurchargeWindow;
use App\Domain\Pricing\Engine\Rules\TaxPolicy;
use App\Domain\Pricing\Models\Extra;
use App\Domain\Pricing\Models\PromoCode;
use App\Domain\Pricing\Models\Surcharge;
use App\Settings\BookingSettings;
use App\Settings\BusinessSettings;
use DateTimeImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Reads the admin-controlled rates from the database for the pricing engine.
 *
 * The rate catalogue is cached and the cache key includes a version number that is
 * bumped whenever a pricing record changes (see PricingCache), so a saved rate is used
 * by the very next quote on the website, the apps and the admin panel.
 */
final class EloquentRateBook implements RateBook
{
    /** @var array<string, mixed>|null */
    private ?array $catalogue = null;

    public function __construct(
        private readonly Cache $cache,
        private readonly PricingCache $pricingCache,
        private readonly BookingSettings $booking,
        private readonly BusinessSettings $business,
    ) {
    }

    public function fixedFare(Place $pickup, Place $dropoff, int $vehicleTypeId): ?FixedFare
    {
        $routes = $this->catalogue()['routes'];

        foreach ($pickup->routeKeys() as $from) {
            foreach ($dropoff->routeKeys() as $to) {
                $route = $routes["{$from}|{$to}"] ?? null;
                if ($route !== null && isset($route['fares'][$vehicleTypeId])) {
                    [$oneWay, $return] = $route['fares'][$vehicleTypeId];

                    return new FixedFare($route['id'], $oneWay, $return, $route['miles'], $route['minutes']);
                }
            }
        }

        return null;
    }

    public function distanceRate(int $vehicleTypeId): ?DistanceRate
    {
        $rate = $this->catalogue()['rates'][$vehicleTypeId] ?? null;

        return $rate === null ? null : new DistanceRate($rate['per_mile_pence'], $rate['minimum_fare_pence'], $rate['starting_fee_pence']);
    }

    public function hourlyRate(int $vehicleTypeId): ?HourlyRate
    {
        $rate = $this->catalogue()['rates'][$vehicleTypeId] ?? null;
        if ($rate === null || $rate['per_hour_pence'] === null) {
            return null;
        }

        return new HourlyRate($rate['per_hour_pence'], $rate['minimum_hours'], $rate['full_day_pence'], $rate['full_day_hours']);
    }

    public function surchargesAt(DateTimeImmutable $moment, int $vehicleTypeId): array
    {
        $local = $moment->setTimezone(new \DateTimeZone((string) config('app.timezone')));
        $rules = [];

        foreach ($this->catalogue()['surcharges'] as $s) {
            $window = new SurchargeWindow(
                new SurchargeRule($s['id'], $s['name'], AdjustmentKind::from($s['kind']), $s['value'], $s['stackable']),
                $s['start_time'], $s['end_time'], $s['days_of_week'], $s['start_date'], $s['end_date'], $s['dates'], $s['vehicle_type_ids'],
            );

            if ($window->appliesAt($local, $vehicleTypeId)) {
                $rules[] = $window->rule;
            }
        }

        return $rules;
    }

    public function extra(string $code): ?ExtraPrice
    {
        $e = $this->catalogue()['extras'][$code] ?? null;

        return $e === null ? null : new ExtraPrice($e['code'], $e['name'], $e['price_pence'], $e['per_leg'], $e['airport_pickup_only'], $e['free_on_airport_pickup'], $e['max_quantity']);
    }

    public function extraStopPence(): int
    {
        return $this->booking->extra_stop_pence;
    }

    public function returnPolicy(): ReturnPolicy
    {
        return new ReturnPolicy($this->booking->return_leg_discount_bps);
    }

    public function partnerTerms(int $partnerId): ?PartnerTerms
    {
        // Partner terms are read fresh: they are few, and a hold must apply at once.
        return Partner::query()->with('routeFares')->find($partnerId)?->toTerms();
    }

    public function promo(string $code): ?PromoRule
    {
        return PromoCode::query()->where('code', strtoupper(trim($code)))->first()?->toRule();
    }

    public function taxPolicy(): TaxPolicy
    {
        return new TaxPolicy($this->business->vat_rate_bps, $this->business->prices_include_vat, $this->business->vat_registered);
    }

    public function freeWaitingMinutes(Place $pickup): int
    {
        if ($pickup->locationId !== null) {
            $override = $this->catalogue()['waiting'][$pickup->locationId] ?? null;
            if ($override !== null) {
                return $override;
            }
        }

        return $pickup->isAirport() ? $this->booking->free_waiting_minutes_airport : $this->booking->free_waiting_minutes_other;
    }

    /** @return array<string, mixed> */
    private function catalogue(): array
    {
        return $this->catalogue ??= $this->cache->remember(
            'pricing:catalogue:v'.$this->pricingCache->version(),
            now()->addMinutes(30),
            fn (): array => $this->buildCatalogue(),
        );
    }

    /** @return array<string, mixed> */
    private function buildCatalogue(): array
    {
        $routes = [];
        TransferRoute::query()->active()->with('fares')->get()->each(function (TransferRoute $route) use (&$routes): void {
            $entry = [
                'id' => $route->id,
                'miles' => $route->miles,
                'minutes' => $route->minutes,
                'fares' => $route->fares->mapWithKeys(fn ($f): array => [$f->vehicle_type_id => [$f->one_way_pence, $f->return_pence]])->all(),
            ];
            $routes[$route->pickupKey().'|'.$route->dropoffKey()] = $entry;
            if ($route->bidirectional) {
                $routes[$route->dropoffKey().'|'.$route->pickupKey()] ??= $entry;
            }
        });

        return [
            'routes' => $routes,
            'rates' => VehicleRate::query()->get()->keyBy('vehicle_type_id')->map(fn (VehicleRate $r): array => $r->only([
                'per_mile_pence', 'minimum_fare_pence', 'starting_fee_pence', 'per_hour_pence', 'minimum_hours', 'full_day_pence', 'full_day_hours',
            ]))->all(),
            'surcharges' => Surcharge::query()->where('is_active', true)->get()->map(fn (Surcharge $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'kind' => $s->kind->value, // scalars only: the cache won't unserialize objects or enums
                'value' => $s->value,
                'stackable' => $s->stackable,
                'start_time' => $s->start_time,
                'end_time' => $s->end_time,
                'days_of_week' => array_map('intval', $s->days_of_week ?? []),
                'start_date' => $s->start_date?->format('Y-m-d'),
                'end_date' => $s->end_date?->format('Y-m-d'),
                'dates' => array_values($s->dates ?? []),
                'vehicle_type_ids' => array_map('intval', $s->vehicle_type_ids ?? []),
            ])->all(),
            'extras' => Extra::query()->where('is_active', true)->get()->keyBy('code')->map(fn (Extra $e): array => $e->only([
                'code', 'name', 'price_pence', 'per_leg', 'airport_pickup_only', 'free_on_airport_pickup', 'max_quantity',
            ]))->all(),
            'waiting' => Location::query()->whereNotNull('free_waiting_minutes')->pluck('free_waiting_minutes', 'id')->all(),
        ];
    }
}
