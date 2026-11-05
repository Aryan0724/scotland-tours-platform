<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

use App\Domain\Pricing\Engine\Rules\DistanceRate;
use App\Domain\Pricing\Engine\Rules\ExtraPrice;
use App\Domain\Pricing\Engine\Rules\FixedFare;
use App\Domain\Pricing\Engine\Rules\HourlyRate;
use App\Domain\Pricing\Engine\Rules\PartnerTerms;
use App\Domain\Pricing\Engine\Rules\PromoRule;
use App\Domain\Pricing\Engine\Rules\ReturnPolicy;
use App\Domain\Pricing\Engine\Rules\SurchargeRule;
use App\Domain\Pricing\Engine\Rules\TaxPolicy;
use DateTimeImmutable;

/**
 * Where the pricing engine reads the admin-controlled rates from.
 *
 * The production implementation reads the database (with caching); tests use an
 * in-memory implementation. Keeping this boundary means the engine never touches
 * Eloquent, HTTP or configuration directly.
 */
interface RateBook
{
    public function fixedFare(Place $pickup, Place $dropoff, int $vehicleTypeId): ?FixedFare;

    public function distanceRate(int $vehicleTypeId): ?DistanceRate;

    public function hourlyRate(int $vehicleTypeId): ?HourlyRate;

    /** @return list<SurchargeRule> surcharges active at this pickup moment for this vehicle */
    public function surchargesAt(DateTimeImmutable $moment, int $vehicleTypeId): array;

    public function extra(string $code): ?ExtraPrice;

    public function extraStopPence(): int;

    public function returnPolicy(): ReturnPolicy;

    public function partnerTerms(int $partnerId): ?PartnerTerms;

    public function promo(string $code): ?PromoRule;

    public function taxPolicy(): TaxPolicy;

    /** Free waiting minutes for a pickup at this place (for example 60 at airports). */
    public function freeWaitingMinutes(Place $pickup): int;
}
