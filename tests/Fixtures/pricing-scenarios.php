<?php

declare(strict_types=1);

/*
 * Pricing scenarios shared by the Pest suite (tests/Unit/Pricing) and the framework-free
 * runner (tools/verify-domain.php). Each scenario returns [actual, expected] pairs.
 */

use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Domain\Pricing\Engine\FareLineType;
use App\Domain\Pricing\Engine\Money;
use App\Domain\Pricing\Engine\QuoteRequest;
use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Engine\Rules\FixedFare;
use App\Domain\Pricing\Engine\Rules\PromoRule;
use App\Domain\Pricing\Engine\Rules\TaxPolicy;
use App\Domain\Pricing\Engine\ServiceType;
use Tests\Support\InMemoryRateBook;
use Tests\Support\PricingFixture as F;

$at = static fn (string $when): DateTimeImmutable => new DateTimeImmutable($when, new DateTimeZone('Europe/London'));

$transfer = static fn (array $overrides = []): QuoteRequest => new QuoteRequest(...array_merge([
    'service' => ServiceType::Transfer,
    'vehicleTypeId' => F::SALOON,
    'pickup' => F::edinburghAirport(),
    'dropoff' => F::balmoral(),
    'pickupAt' => $at('2026-11-21 14:30'),
], $overrides));

return [
    'admin guide worked example: fixed fare, night, child seat, promo = £42.30' => function () use ($transfer, $at): array {
        $q = F::engine()->quote($transfer(['pickupAt' => $at('2026-11-21 23:30'), 'extras' => ['child_seat' => 1], 'promoCode' => 'welcome10']));

        return [
            [$q->total->pence, 4230],
            [array_map(fn ($l) => $l->amount->pence, $q->lines), [3500, 700, 500, -470]],
            [$q->promo->applied, true],
            [$q->tax->pence, 705], // VAT included: 4230 x 20 / 120
        ];
    },

    'hotel inherits its zone fixed fare (Balmoral is in the city centre zone)' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer());

        return [[$q->routeId, F::ROUTE_EDI_CITY], [$q->total->pence, 3500], [$q->lines[0]->type, FareLineType::FixedFare]];
    },

    'fixed fare is per vehicle type' => function () use ($transfer): array {
        return [[F::engine()->quote($transfer(['vehicleTypeId' => F::EXECUTIVE]))->total->pence, 7800]];
    },

    'no fixed route: distance x rate' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer(['dropoff' => F::fortWilliam()]));
        $miles = $q->outwardLeg->miles;

        return [[$q->routeId, null], [$q->lines[0]->type, FareLineType::DistanceFare], [$q->total->pence, (int) round($miles * 260)]];
    },

    'short distance journey tops up to the minimum fare' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer(['pickup' => F::balmoral(), 'dropoff' => F::leith()]));

        return [[$q->total->pence, 4000], [$q->lines[array_key_last($q->lines)]->type, FareLineType::MinimumFareTopUp]];
    },

    'starting fee is added for vehicles that have one' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer(['dropoff' => F::fortWilliam(), 'vehicleTypeId' => F::MPV]));
        $types = array_map(fn ($l) => $l->type, $q->lines);

        return [[in_array(FareLineType::StartingFee, $types, true), true]];
    },

    'return journey: 10% off the return leg' => function () use ($transfer, $at): array {
        $q = F::engine()->quote($transfer(['returnJourney' => true, 'returnAt' => $at('2026-11-25 10:00')]));

        return [[$q->total->pence, 3500 + 3500 - 350]];
    },

    'return journey: route with a set return price uses it' => function () use ($transfer, $at): array {
        $q = F::engine()->quote($transfer(['dropoff' => F::oldCourseHotel(), 'returnJourney' => true, 'returnAt' => $at('2026-11-25 10:00')]));

        return [[$q->total->pence, 14500 + 26000]];
    },

    'return leg gets its own surcharge when it runs at night' => function () use ($transfer, $at): array {
        $q = F::engine()->quote($transfer(['returnJourney' => true, 'returnAt' => $at('2026-11-25 05:00')]));

        // outward 3500; return 3500 + night 700 = 4200, less 10% = 3780
        return [[$q->total->pence, 3500 + 3780]];
    },

    'per-leg extras are charged both ways on a return' => function () use ($transfer, $at): array {
        $q = F::engine()->quote($transfer(['returnJourney' => true, 'returnAt' => $at('2026-11-25 10:00'), 'extras' => ['child_seat' => 2]]));
        $extra = array_values(array_filter($q->lines, fn ($l) => $l->type === FareLineType::Extra))[0];

        return [[$extra->amount->pence, 2000], [str_contains($extra->label, 'both ways'), true]];
    },

    'meet and greet is free on an airport pickup' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer(['extras' => ['meet_greet' => 1]]));

        return [[$q->total->pence, 3500]];
    },

    'meet and greet is not offered when pickup is not an airport' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer(['pickup' => F::balmoral(), 'dropoff' => F::edinburghAirport(), 'extras' => ['meet_greet' => 1]]));
        $types = array_map(fn ($l) => $l->type, $q->lines);

        return [[in_array(FareLineType::Extra, $types, true), false]];
    },

    'extra stops are charged per stop' => function () use ($transfer): array {
        return [[F::engine()->quote($transfer(['extraStops' => 2]))->total->pence, 3500 + 2000]];
    },

    'extras are capped at their maximum quantity' => function () use ($transfer): array {
        return [[F::engine()->quote($transfer(['extras' => ['wait_30' => 4]]))->total->pence, 3500 + 2000]];
    },

    'non-stackable surcharges do not add up: the largest wins (Hogmanay night)' => function () use ($transfer, $at): array {
        $q = F::engine()->quote($transfer(['pickupAt' => $at('2026-12-31 23:30')]));
        $surcharges = array_values(array_filter($q->lines, fn ($l) => $l->type === FareLineType::Surcharge));

        return [[count($surcharges), 1], [$surcharges[0]->amount->pence, 875]];
    },

    'stackable event surcharge adds on top' => function () use ($transfer, $at): array {
        $q = F::engine()->quote($transfer(['pickupAt' => $at('2027-07-15 23:30')]));

        return [[$q->total->pence, 3500 + 700 + 1500]];
    },

    'night window crosses midnight but does not apply at 06:00' => function () use ($transfer, $at): array {
        return [
            [F::engine()->quote($transfer(['pickupAt' => $at('2026-11-22 05:59')]))->total->pence, 4200],
            [F::engine()->quote($transfer(['pickupAt' => $at('2026-11-22 06:00')]))->total->pence, 3500],
        ];
    },

    'partner percentage rate applies to the subtotal' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer(['partnerId' => F::PARTNER_BALMORAL, 'extras' => ['child_seat' => 1]]));

        return [[$q->total->pence, 4000 - 400], [$q->partnerId, F::PARTNER_BALMORAL]];
    },

    'partner special fixed fare replaces the public fare with no further discount' => function () use ($transfer): array {
        $q = F::engine()->quote($transfer(['dropoff' => F::oldCourseHotel(), 'partnerId' => F::PARTNER_FIXED]));

        return [[$q->total->pence, 12500], [$q->lines[0]->label, 'Partner fixed fare']];
    },

    'partner with bookings on hold cannot be quoted' => function () use ($transfer): array {
        try {
            F::engine()->quote($transfer(['partnerId' => F::PARTNER_ON_HOLD]));

            return [['no exception', UnquotableJourney::class]];
        } catch (UnquotableJourney $e) {
            return [[get_class($e), UnquotableJourney::class]];
        }
    },

    'promo: below minimum fare is rejected with a reason' => function () use ($transfer): array {
        $book = F::rateBook();
        $book->addPromo(new PromoRule(9, 'BIG', AdjustmentKind::Percent, 1000, minimumFarePence: 10000));
        $q = F::engine($book)->quote($transfer(['promoCode' => 'BIG']));

        return [[$q->promo->applied, false], [$q->promo->rejectionReason, 'This code needs a fare of at least £100.00.'], [$q->total->pence, 3500]];
    },

    'promo: vehicle restriction' => function () use ($transfer): array {
        return [
            [F::engine()->quote($transfer(['promoCode' => 'GOLF15']))->promo->applied, false],
            [F::engine()->quote($transfer(['promoCode' => 'GOLF15', 'vehicleTypeId' => F::EXECUTIVE]))->total->pence, 7800 - 1170],
        ];
    },

    'promo: usage limit reached' => function () use ($transfer): array {
        return [[F::engine()->quote($transfer(['promoCode' => 'TENOFF']))->promo->rejectionReason, 'This code has reached its usage limit.']];
    },

    'promo: outside its travel dates' => function () use ($transfer, $at): array {
        return [
            [F::engine()->quote($transfer(['promoCode' => 'SUMMER']))->promo->applied, false],
            [F::engine()->quote($transfer(['promoCode' => 'SUMMER', 'pickupAt' => $at('2027-07-01 12:00')]))->promo->applied, true],
        ];
    },

    'promo: unknown code' => function () use ($transfer): array {
        return [[F::engine()->quote($transfer(['promoCode' => 'NOPE']))->promo->applied, false]];
    },

    'hourly hire respects the minimum hours' => function () use ($at): array {
        $q = F::engine()->quote(new QuoteRequest(ServiceType::Hourly, F::EXECUTIVE, F::balmoral(), $at('2026-11-21 10:00'), hours: 2));

        return [[$q->total->pence, 3 * 8500], [str_contains($q->lines[0]->label, 'minimum 3 hours'), true]];
    },

    'hourly hire uses the full-day rate from 8 hours' => function () use ($at): array {
        $q = F::engine()->quote(new QuoteRequest(ServiceType::Hourly, F::EXECUTIVE, F::balmoral(), $at('2026-11-21 10:00'), hours: 9));

        return [[$q->total->pence, 61200 + 8500]];
    },

    'VAT added on top when prices exclude VAT' => function () use ($transfer): array {
        $book = new InMemoryRateBook(tax: new TaxPolicy(2000, false));
        $book->addFixedFare('location:1', 'zone:10', F::SALOON, new FixedFare(F::ROUTE_EDI_CITY, 3500));
        $q = F::engine($book)->quote($transfer());

        return [[$q->total->pence, 4200], [$q->tax->pence, 700], [$q->lines[array_key_last($q->lines)]->type, FareLineType::Tax]];
    },

    'free waiting minutes depend on pickup type' => function () use ($transfer): array {
        return [
            [F::engine()->quote($transfer())->freeWaitingMinutes, 60],
            [F::engine()->quote($transfer(['pickup' => F::balmoral(), 'dropoff' => F::edinburghAirport()]))->freeWaitingMinutes, 15],
        ];
    },

    'quote snapshot is complete and serialisable' => function () use ($transfer): array {
        $snapshot = F::engine()->quote($transfer(['promoCode' => 'WELCOME10']))->toArray();

        return [
            [array_keys($snapshot), ['engine_version', 'lines', 'total_pence', 'tax_pence', 'tax_included', 'route_id', 'partner_id', 'miles', 'minutes', 'free_waiting_minutes', 'promo']],
            [json_decode((string) json_encode($snapshot), true) == $snapshot, true],
        ];
    },

    'money rounds half up in pence' => function (): array {
        return [
            [Money::pence(4700)->percent(1000)->pence, 470],
            [Money::pence(4705)->percent(1000)->pence, 471],
            [Money::pence(-4705)->percent(1000)->pence, -471],
            [Money::pounds('42.30')->pence, 4230],
            [Money::pence(4230)->format(), '£42.30'],
        ];
    },
];
