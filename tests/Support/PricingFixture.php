<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Pricing\Engine\HaversineDistanceCalculator;
use App\Domain\Pricing\Engine\Place;
use App\Domain\Pricing\Engine\PlaceKind;
use App\Domain\Pricing\Engine\PricingEngine;
use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Engine\Rules\DistanceRate;
use App\Domain\Pricing\Engine\Rules\ExtraPrice;
use App\Domain\Pricing\Engine\Rules\FixedFare;
use App\Domain\Pricing\Engine\Rules\HourlyRate;
use App\Domain\Pricing\Engine\Rules\PartnerTerms;
use App\Domain\Pricing\Engine\Rules\PromoRule;
use App\Domain\Pricing\Engine\Rules\SurchargeRule;
use App\Domain\Pricing\Engine\Rules\SurchargeWindow;

/**
 * A small, realistic rate book used across pricing tests.
 * Figures follow the worked example in the admin guide (Edinburgh Airport to the
 * city centre, Saloon £35, night surcharge 20%, child seat £5, WELCOME10 10% off).
 */
final class PricingFixture
{
    public const SALOON = 1;

    public const EXECUTIVE = 2;

    public const MPV = 3;

    public const MINIBUS = 4;

    public const ROUTE_EDI_CITY = 100;

    public const ROUTE_EDI_STANDREWS = 101;

    public const PARTNER_BALMORAL = 7;

    public const PARTNER_ON_HOLD = 8;

    public const PARTNER_FIXED = 9;

    public static function rateBook(): InMemoryRateBook
    {
        $book = new InMemoryRateBook();

        // Edinburgh Airport <-> Edinburgh City Centre zone
        $book->addFixedFare('location:1', 'zone:10', self::SALOON, new FixedFare(self::ROUTE_EDI_CITY, 3500, null, 8, 26));
        $book->addFixedFare('location:1', 'zone:10', self::EXECUTIVE, new FixedFare(self::ROUTE_EDI_CITY, 7800, null, 8, 26));
        $book->addFixedFare('location:1', 'zone:10', self::MPV, new FixedFare(self::ROUTE_EDI_CITY, 8500, null, 8, 26));

        // Edinburgh Airport <-> St Andrews zone, with a set return price for the saloon
        $book->addFixedFare('location:1', 'zone:20', self::SALOON, new FixedFare(self::ROUTE_EDI_STANDREWS, 14500, 26000, 50, 70));

        foreach ([self::SALOON => [260, 4000, 0], self::EXECUTIVE => [360, 6000, 0], self::MPV => [390, 7000, 500], self::MINIBUS => [550, 11000, 1000]] as $vehicle => [$perMile, $min, $start]) {
            $book->setDistanceRate($vehicle, new DistanceRate($perMile, $min, $start));
        }

        $book->setHourlyRate(self::EXECUTIVE, new HourlyRate(8500, 3, 61200, 8));

        $book->addSurcharge(new SurchargeWindow(new SurchargeRule(1, 'Night', AdjustmentKind::Percent, 2000), startTime: '23:00', endTime: '06:00'));
        $book->addSurcharge(new SurchargeWindow(new SurchargeRule(2, 'Hogmanay', AdjustmentKind::Percent, 2500), startDate: '2026-12-30', endDate: '2027-01-02'));
        $book->addSurcharge(new SurchargeWindow(new SurchargeRule(3, 'The Open, event day', AdjustmentKind::Fixed, 1500, stackable: true), dates: ['2027-07-15']));

        $book->addExtra(new ExtraPrice('child_seat', 'Child seat', 500));
        $book->addExtra(new ExtraPrice('booster_seat', 'Booster seat', 500));
        $book->addExtra(new ExtraPrice('meet_greet', 'Meet and greet', 1000, perLeg: false, airportPickupOnly: true, freeOnAirportPickup: true));
        $book->addExtra(new ExtraPrice('wait_30', 'Waiting package, 30 minutes', 2000, perLeg: false, maxQuantity: 1));

        $book->addPartner(new PartnerTerms(self::PARTNER_BALMORAL, 'The Balmoral', 1000));
        $book->addPartner(new PartnerTerms(self::PARTNER_ON_HOLD, 'Overdue Hotel', 500, bookingsOnHold: true));
        $book->addPartner(new PartnerTerms(self::PARTNER_FIXED, 'Old Course Hotel', 0, [self::ROUTE_EDI_STANDREWS.':'.self::SALOON => 12500]));

        $book->addPromo(new PromoRule(1, 'WELCOME10', AdjustmentKind::Percent, 1000, minimumFarePence: 3000));
        $book->addPromo(new PromoRule(2, 'GOLF15', AdjustmentKind::Percent, 1500, vehicleTypeIds: [self::EXECUTIVE, self::MPV]));
        $book->addPromo(new PromoRule(3, 'TENOFF', AdjustmentKind::Fixed, 1000, usageLimit: 5, timesUsed: 5));
        $book->addPromo(new PromoRule(4, 'SUMMER', AdjustmentKind::Percent, 1000, startsAt: new \DateTimeImmutable('2027-06-01'), endsAt: new \DateTimeImmutable('2027-08-31 23:59:59')));

        return $book;
    }

    public static function engine(?InMemoryRateBook $book = null): PricingEngine
    {
        return new PricingEngine($book ?? self::rateBook(), new HaversineDistanceCalculator());
    }

    public static function edinburghAirport(): Place
    {
        return Place::location(1, 'Edinburgh Airport (EDI)', PlaceKind::Airport, null, 55.9500, -3.3725);
    }

    public static function balmoral(): Place
    {
        return Place::location(30, 'The Balmoral Hotel', PlaceKind::Hotel, 10, 55.9533, -3.1895);
    }

    public static function oldCourseHotel(): Place
    {
        return Place::location(31, 'Old Course Hotel, St Andrews', PlaceKind::Hotel, 20, 56.3418, -2.8104);
    }

    public static function fortWilliam(): Place
    {
        return Place::location(32, 'Fort William', PlaceKind::City, null, 56.8198, -5.1052);
    }

    public static function leith(): Place
    {
        return Place::address('Ocean Terminal, Leith', 55.9810, -3.1770);
    }
}
