<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Engine\Rules\Leg;
use App\Domain\Pricing\Engine\Rules\PartnerTerms;
use App\Domain\Pricing\Engine\Rules\PromoRule;
use App\Domain\Pricing\Engine\Rules\SurchargeRule;
use DateTimeImmutable;

/**
 * The one pricing engine used by the website, the apps and the admin panel.
 *
 * Order of calculation (from the admin guide):
 *  1. Base fare: fixed route fare, otherwise distance x rate (+ starting fee, minimum fare); or hourly hire
 *  2. Surcharges for the pickup date and time of each leg
 *  3. Return journey pricing (discount on the return leg, or the route's set return price)
 *  4. Extras and extra stops
 *  5. Partner's agreed rate (special fixed fare, or a percentage discount)
 *  6. Promo code
 *  7. VAT (included in the price, or added on top)
 */
final readonly class PricingEngine
{
    public const VERSION = '1.0';

    public function __construct(
        private RateBook $rates,
        private DistanceCalculator $distances,
    ) {
    }

    public function quote(QuoteRequest $request): Quote
    {
        $partner = $this->partner($request);
        $lines = [];
        $routeId = null;
        $outwardLeg = null;
        $partnerFixedFareUsed = false;

        if ($request->service === ServiceType::Hourly) {
            $lines = [...$lines, ...$this->hourlyBase($request)];
            $lines = [...$lines, ...$this->surcharges($lines, $request->pickupAt, $request->vehicleTypeId, '')];
        } else {
            // Outward leg
            $outward = $this->transferLeg($request->pickup, $request->dropoff, $request->pickupAt, $request->vehicleTypeId, $partner, '');
            $lines = [...$lines, ...$outward['lines']];
            $routeId = $outward['routeId'];
            $outwardLeg = $outward['leg'];
            $partnerFixedFareUsed = $outward['partnerFixedFare'];

            // Return leg
            if ($request->returnJourney) {
                $lines = [...$lines, ...$this->returnLeg($request, $partner, $outward)];
            }
        }

        $lines = [...$lines, ...$this->extras($request)];

        $subtotal = $this->sum($lines);

        if ($partner !== null && ! $partnerFixedFareUsed && $partner->discountBps > 0) {
            $discount = $subtotal->percent($partner->discountBps)->negate();
            $lines[] = new FareLine(FareLineType::PartnerDiscount, $partner->name.' partner rate ('.$this->pct($partner->discountBps).')', $discount, 'partner:'.$partner->partnerId);
            $subtotal = $subtotal->plus($discount);
        }

        [$promoLine, $promoOutcome] = $this->promo($request, $subtotal, $routeId);
        if ($promoLine !== null) {
            $lines[] = $promoLine;
            $subtotal = $subtotal->plus($promoLine->amount);
        }

        $subtotal = $subtotal->max(Money::zero());

        $policy = $this->rates->taxPolicy();
        $tax = Money::zero();
        $total = $subtotal;

        if ($policy->enabled && $policy->rateBps > 0) {
            if ($policy->pricesIncludeTax) {
                // VAT portion of a VAT-inclusive amount: total x rate / (1 + rate)
                $tax = Money::pence(intdiv($subtotal->pence * $policy->rateBps + intdiv(10_000 + $policy->rateBps, 2), 10_000 + $policy->rateBps));
            } else {
                $tax = $subtotal->percent($policy->rateBps);
                $lines[] = new FareLine(FareLineType::Tax, 'VAT ('.$this->pct($policy->rateBps).')', $tax);
                $total = $subtotal->plus($tax);
            }
        }

        return new Quote(
            lines: $lines,
            total: $total,
            tax: $tax,
            taxIncluded: $policy->pricesIncludeTax,
            outwardLeg: $outwardLeg,
            routeId: $routeId,
            freeWaitingMinutes: $this->rates->freeWaitingMinutes($request->pickup),
            promo: $promoOutcome,
            partnerId: $partner?->partnerId,
        );
    }

    /**
     * @return array{lines: list<FareLine>, routeId: ?int, leg: ?Leg, partnerFixedFare: bool, fixedReturnPence: ?int}
     */
    private function transferLeg(Place $from, Place $to, DateTimeImmutable $at, int $vehicleTypeId, ?PartnerTerms $partner, string $legLabel): array
    {
        $fixed = $this->rates->fixedFare($from, $to, $vehicleTypeId);

        if ($fixed !== null) {
            $partnerFare = $partner?->fixedFareFor($fixed->routeId, $vehicleTypeId);
            $lines = [$partnerFare !== null
                ? new FareLine(FareLineType::FixedFare, trim('Partner fixed fare '.$legLabel), Money::pence($partnerFare), 'route:'.$fixed->routeId)
                : new FareLine(FareLineType::FixedFare, trim('Fixed fare '.$legLabel), Money::pence($fixed->oneWayPence), 'route:'.$fixed->routeId)];
            $leg = $fixed->miles !== null ? new Leg($fixed->miles, $fixed->minutes ?? 0) : $this->distances->between($from, $to, $at);

            return [
                'lines' => [...$lines, ...$this->surcharges($lines, $at, $vehicleTypeId, $legLabel)],
                'routeId' => $fixed->routeId,
                'leg' => $leg,
                'partnerFixedFare' => $partnerFare !== null,
                'fixedReturnPence' => $fixed->returnPence,
            ];
        }

        $rate = $this->rates->distanceRate($vehicleTypeId) ?? throw UnquotableJourney::noRateForVehicle($vehicleTypeId);
        $leg = $this->distances->between($from, $to, $at) ?? throw UnquotableJourney::distanceUnavailable();

        $lines = [];
        $distanceFare = Money::pence((int) round($leg->miles * $rate->perMilePence, 0, PHP_ROUND_HALF_UP));
        $lines[] = new FareLine(FareLineType::DistanceFare, trim(sprintf('%s miles at %s a mile %s', $this->miles($leg->miles), Money::pence($rate->perMilePence)->format(), $legLabel)), $distanceFare);

        if ($rate->startingFeePence > 0) {
            $lines[] = new FareLine(FareLineType::StartingFee, trim('Starting fee '.$legLabel), Money::pence($rate->startingFeePence));
        }

        $sum = $this->sum($lines);
        $minimum = Money::pence($rate->minimumFarePence);
        if ($sum->lessThan($minimum)) {
            $lines[] = new FareLine(FareLineType::MinimumFareTopUp, trim('Minimum fare applies '.$legLabel), $minimum->minus($sum));
        }

        return [
            'lines' => [...$lines, ...$this->surcharges($lines, $at, $vehicleTypeId, $legLabel)],
            'routeId' => null,
            'leg' => $leg,
            'partnerFixedFare' => false,
            'fixedReturnPence' => null,
        ];
    }

    /**
     * @param  array{lines: list<FareLine>, routeId: ?int, leg: ?Leg, partnerFixedFare: bool, fixedReturnPence: ?int}  $outward
     * @return list<FareLine>
     */
    private function returnLeg(QuoteRequest $request, ?PartnerTerms $partner, array $outward): array
    {
        $returnAt = $request->returnAt ?? $request->pickupAt;
        \assert($request->dropoff !== null);

        // The route has a set return price: use it as the return leg, no further return discount.
        if ($outward['fixedReturnPence'] !== null && ! $outward['partnerFixedFare']) {
            $lines = [new FareLine(FareLineType::ReturnLeg, 'Return journey (set return price)', Money::pence($outward['fixedReturnPence']), 'route:'.$outward['routeId'])];

            return [...$lines, ...$this->surcharges($lines, $returnAt, $request->vehicleTypeId, '(return)')];
        }

        $leg = $this->transferLeg($request->dropoff, $request->pickup, $returnAt, $request->vehicleTypeId, $partner, '(return)');
        $lines = $leg['lines'];

        $bps = $this->rates->returnPolicy()->returnLegDiscountBps;
        if ($bps > 0) {
            $lines[] = new FareLine(FareLineType::ReturnLeg, 'Return journey discount ('.$this->pct($bps).' off the return leg)', $this->sum($lines)->percent($bps)->negate());
        }

        return $lines;
    }

    /** @return list<FareLine> */
    private function hourlyBase(QuoteRequest $request): array
    {
        $rate = $this->rates->hourlyRate($request->vehicleTypeId) ?? throw UnquotableJourney::noRateForVehicle($request->vehicleTypeId);
        $hours = max($request->hours, $rate->minimumHours);

        if ($rate->fullDayPence !== null && $hours >= $rate->fullDayHours) {
            $lines = [new FareLine(FareLineType::Hourly, "Full day ({$rate->fullDayHours} hours)", Money::pence($rate->fullDayPence))];
            $extraHours = $hours - $rate->fullDayHours;
            if ($extraHours > 0) {
                $lines[] = new FareLine(FareLineType::Hourly, "{$extraHours} extra hour".($extraHours > 1 ? 's' : ''), Money::pence($rate->perHourPence * $extraHours));
            }

            return $lines;
        }

        $label = $hours.' hours at '.Money::pence($rate->perHourPence)->format().' an hour';
        if ($hours > $request->hours) {
            $label .= " (minimum {$rate->minimumHours} hours)";
        }

        return [new FareLine(FareLineType::Hourly, $label, Money::pence($rate->perHourPence * $hours))];
    }

    /**
     * Surcharges are worked out on the leg's base fare. Non-stackable surcharges do not add up:
     * only the largest applies. Stackable ones (for example an event surcharge) are added on top.
     *
     * @param  list<FareLine>  $baseLines
     * @return list<FareLine>
     */
    private function surcharges(array $baseLines, DateTimeImmutable $at, int $vehicleTypeId, string $legLabel): array
    {
        $base = $this->sum($baseLines);
        $rules = $this->rates->surchargesAt($at, $vehicleTypeId);

        $amount = static fn (SurchargeRule $r): Money => $r->kind === AdjustmentKind::Percent ? $base->percent($r->value) : Money::pence($r->value);

        $stackable = array_values(array_filter($rules, static fn (SurchargeRule $r): bool => $r->stackable));
        $exclusive = array_values(array_filter($rules, static fn (SurchargeRule $r): bool => ! $r->stackable));

        usort($exclusive, static fn (SurchargeRule $a, SurchargeRule $b): int => $amount($b)->pence <=> $amount($a)->pence);
        $applied = $exclusive === [] ? $stackable : [$exclusive[0], ...$stackable];

        return array_map(fn (SurchargeRule $r): FareLine => new FareLine(
            FareLineType::Surcharge,
            trim($r->name.($r->kind === AdjustmentKind::Percent ? ' ('.$this->pct($r->value).')' : '').' '.$legLabel),
            $amount($r),
            'surcharge:'.$r->id,
        ), $applied);
    }

    /** @return list<FareLine> */
    private function extras(QuoteRequest $request): array
    {
        $lines = [];
        $legs = $request->service === ServiceType::Transfer && $request->returnJourney ? 2 : 1;

        foreach ($request->extras as $code => $quantity) {
            if ($quantity <= 0) {
                continue;
            }

            $extra = $this->rates->extra($code);
            if ($extra === null) {
                continue;
            }

            $quantity = min($quantity, $extra->maxQuantity);
            $airportLegs = ($request->pickup->isAirport() ? 1 : 0) + ($legs === 2 && $request->dropoff?->isAirport() ? 1 : 0);

            if ($extra->airportPickupOnly && $airportLegs === 0) {
                continue;
            }

            $timesCharged = $extra->perLeg ? $legs : 1;
            $unit = Money::pence($extra->pricePence);

            if ($extra->freeOnAirportPickup && $airportLegs > 0) {
                $chargeableLegs = $extra->perLeg ? max(0, $legs - $airportLegs) : 0;
                $lines[] = new FareLine(FareLineType::Extra, $extra->name.($quantity > 1 ? " x{$quantity}" : ''), $unit->times($quantity * $chargeableLegs), 'extra:'.$code);

                continue;
            }

            $label = $extra->name.($quantity > 1 ? " x{$quantity}" : '').($timesCharged > 1 ? ' (both ways)' : '');
            $lines[] = new FareLine(FareLineType::Extra, $label, $unit->times($quantity * $timesCharged), 'extra:'.$code);
        }

        if ($request->extraStops > 0) {
            $lines[] = new FareLine(
                FareLineType::ExtraStop,
                $request->extraStops === 1 ? 'Extra stop' : "Extra stops x{$request->extraStops}",
                Money::pence($this->rates->extraStopPence() * $request->extraStops),
            );
        }

        return $lines;
    }

    private function partner(QuoteRequest $request): ?PartnerTerms
    {
        if ($request->partnerId === null) {
            return null;
        }

        $terms = $this->rates->partnerTerms($request->partnerId);
        if ($terms === null || ! $terms->active) {
            return null;
        }

        if ($terms->bookingsOnHold) {
            throw UnquotableJourney::partnerUnavailable($terms->name);
        }

        return $terms;
    }

    /** @return array{0: ?FareLine, 1: PromoOutcome} */
    private function promo(QuoteRequest $request, Money $subtotal, ?int $routeId): array
    {
        $code = $request->promoCode !== null ? strtoupper(trim($request->promoCode)) : '';
        if ($code === '') {
            return [null, PromoOutcome::none()];
        }

        $rule = $this->rates->promo($code);
        $reason = $this->promoRejection($rule, $request, $subtotal, $routeId);
        if ($reason !== null) {
            return [null, PromoOutcome::rejected($code, $reason)];
        }

        \assert($rule !== null);
        $discount = $rule->kind === AdjustmentKind::Percent
            ? $subtotal->percent($rule->value)
            : Money::pence($rule->value)->min($subtotal);

        $label = 'Promo '.$rule->code.($rule->kind === AdjustmentKind::Percent ? ' ('.$this->pct($rule->value).' off)' : '');

        return [new FareLine(FareLineType::Promo, $label, $discount->negate(), 'promo:'.$rule->id), PromoOutcome::applied($rule->code, $rule->id)];
    }

    private function promoRejection(?PromoRule $rule, QuoteRequest $request, Money $subtotal, ?int $routeId): ?string
    {
        if ($rule === null || ! $rule->active) {
            return "That code isn't valid. Check the spelling, or remove it to continue.";
        }

        $at = $request->pickupAt;
        if (($rule->startsAt !== null && $at < $rule->startsAt) || ($rule->endsAt !== null && $at > $rule->endsAt)) {
            return 'This code is not valid for your travel date.';
        }

        if ($rule->usageLimit !== null && $rule->timesUsed >= $rule->usageLimit) {
            return 'This code has reached its usage limit.';
        }

        if ($subtotal->pence < $rule->minimumFarePence) {
            return 'This code needs a fare of at least '.Money::pence($rule->minimumFarePence)->format().'.';
        }

        if ($rule->vehicleTypeIds !== [] && ! in_array($request->vehicleTypeId, $rule->vehicleTypeIds, true)) {
            return 'This code does not apply to the car you chose.';
        }

        if ($rule->routeIds !== [] && ($routeId === null || ! in_array($routeId, $rule->routeIds, true))) {
            return 'This code does not apply to this journey.';
        }

        return null;
    }

    /** @param list<FareLine> $lines */
    private function sum(array $lines): Money
    {
        return array_reduce($lines, static fn (Money $carry, FareLine $l): Money => $carry->plus($l->amount), Money::zero());
    }

    private function pct(int $bps): string
    {
        $value = $bps / 100;

        return (floor($value) === $value ? (string) (int) $value : rtrim(rtrim(number_format($value, 2), '0'), '.')).'%';
    }

    private function miles(float $miles): string
    {
        return rtrim(rtrim(number_format($miles, 1), '0'), '.');
    }
}
