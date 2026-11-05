<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Pricing\Engine\Place;
use App\Domain\Pricing\Engine\PricingEngine;
use App\Domain\Pricing\Engine\Quote;
use App\Domain\Pricing\Engine\QuoteRequest;
use App\Domain\Pricing\Engine\ServiceType;
use App\Domain\Pricing\Infrastructure\PlaceResolver;

/**
 * Prices a journey for the website, apps and admin panel through the one pricing engine.
 *
 * @return array{quote: Quote, pickup: Place, dropoff: ?Place}
 */
final readonly class QuoteJourney
{
    public function __construct(
        private PricingEngine $engine,
        private PlaceResolver $places,
    ) {
    }

    /** @return array{quote: Quote, pickup: Place, dropoff: ?Place} */
    public function handle(JourneyData $journey): array
    {
        $pickup = $this->places->resolve($journey->pickup) ?? throw BookingRuleViolation::unknownPlace('pick-up');
        $dropoff = null;

        if ($journey->service !== ServiceType::Hourly) {
            $dropoff = $this->places->resolve($journey->dropoff ?? []) ?? throw BookingRuleViolation::unknownPlace('drop-off');
        }

        $quote = $this->engine->quote(new QuoteRequest(
            service: $journey->service === ServiceType::Tour ? ServiceType::Transfer : $journey->service,
            vehicleTypeId: $journey->vehicleTypeId,
            pickup: $pickup,
            pickupAt: $journey->pickupAt->toDateTimeImmutable(),
            dropoff: $dropoff,
            hours: $journey->hours,
            returnJourney: $journey->returnJourney && $journey->service !== ServiceType::Hourly,
            returnAt: $journey->returnAt?->toDateTimeImmutable(),
            extras: $journey->extras,
            extraStops: $journey->extraStops,
            promoCode: $journey->promoCode,
            partnerId: $journey->partnerId,
            passengers: $journey->passengers,
            luggage: $journey->luggage,
        ));

        return ['quote' => $quote, 'pickup' => $pickup, 'dropoff' => $dropoff];
    }
}
