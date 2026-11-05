<?php

declare(strict_types=1);

namespace Tests\Support;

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
use DateTimeImmutable;

/** A RateBook held in memory, for pricing-engine tests. */
final class InMemoryRateBook implements RateBook
{
    /** @var array<string, FixedFare> "from|to|vehicle" => fare */
    private array $fixed = [];

    /** @var array<int, DistanceRate> */
    private array $distance = [];

    /** @var array<int, HourlyRate> */
    private array $hourly = [];

    /** @var list<SurchargeWindow> */
    private array $surcharges = [];

    /** @var array<string, ExtraPrice> */
    private array $extras = [];

    /** @var array<int, PartnerTerms> */
    private array $partners = [];

    /** @var array<string, PromoRule> */
    private array $promos = [];

    public function __construct(
        private ReturnPolicy $returnPolicy = new ReturnPolicy(1000),
        private TaxPolicy $tax = new TaxPolicy(2000, true),
        private int $extraStopPence = 1000,
        private int $airportFreeWaiting = 60,
        private int $otherFreeWaiting = 15,
    ) {
    }

    public function addFixedFare(string $fromKey, string $toKey, int $vehicleTypeId, FixedFare $fare, bool $bothWays = true): self
    {
        $this->fixed["{$fromKey}|{$toKey}|{$vehicleTypeId}"] = $fare;
        if ($bothWays) {
            $this->fixed["{$toKey}|{$fromKey}|{$vehicleTypeId}"] = $fare;
        }

        return $this;
    }

    public function setDistanceRate(int $vehicleTypeId, DistanceRate $rate): self
    {
        $this->distance[$vehicleTypeId] = $rate;

        return $this;
    }

    public function setHourlyRate(int $vehicleTypeId, HourlyRate $rate): self
    {
        $this->hourly[$vehicleTypeId] = $rate;

        return $this;
    }

    public function addSurcharge(SurchargeWindow $window): self
    {
        $this->surcharges[] = $window;

        return $this;
    }

    public function addExtra(ExtraPrice $extra): self
    {
        $this->extras[$extra->code] = $extra;

        return $this;
    }

    public function addPartner(PartnerTerms $terms): self
    {
        $this->partners[$terms->partnerId] = $terms;

        return $this;
    }

    public function addPromo(PromoRule $promo): self
    {
        $this->promos[strtoupper($promo->code)] = $promo;

        return $this;
    }

    public function fixedFare(Place $pickup, Place $dropoff, int $vehicleTypeId): ?FixedFare
    {
        foreach ($pickup->routeKeys() as $from) {
            foreach ($dropoff->routeKeys() as $to) {
                if (isset($this->fixed["{$from}|{$to}|{$vehicleTypeId}"])) {
                    return $this->fixed["{$from}|{$to}|{$vehicleTypeId}"];
                }
            }
        }

        return null;
    }

    public function distanceRate(int $vehicleTypeId): ?DistanceRate
    {
        return $this->distance[$vehicleTypeId] ?? null;
    }

    public function hourlyRate(int $vehicleTypeId): ?HourlyRate
    {
        return $this->hourly[$vehicleTypeId] ?? null;
    }

    public function surchargesAt(DateTimeImmutable $moment, int $vehicleTypeId): array
    {
        $rules = [];
        foreach ($this->surcharges as $window) {
            if ($window->appliesAt($moment, $vehicleTypeId)) {
                $rules[] = $window->rule;
            }
        }

        /** @var list<SurchargeRule> $rules */
        return $rules;
    }

    public function extra(string $code): ?ExtraPrice
    {
        return $this->extras[$code] ?? null;
    }

    public function extraStopPence(): int
    {
        return $this->extraStopPence;
    }

    public function returnPolicy(): ReturnPolicy
    {
        return $this->returnPolicy;
    }

    public function partnerTerms(int $partnerId): ?PartnerTerms
    {
        return $this->partners[$partnerId] ?? null;
    }

    public function promo(string $code): ?PromoRule
    {
        return $this->promos[strtoupper($code)] ?? null;
    }

    public function taxPolicy(): TaxPolicy
    {
        return $this->tax;
    }

    public function freeWaitingMinutes(Place $pickup): int
    {
        return $pickup->isAirport() ? $this->airportFreeWaiting : $this->otherFreeWaiting;
    }
}
