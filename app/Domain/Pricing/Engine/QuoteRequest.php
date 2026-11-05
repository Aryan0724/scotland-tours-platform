<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Everything the pricing engine needs to price one journey request.
 * Built by the website, apps and admin panel alike, so all three get the same fare.
 */
final readonly class QuoteRequest
{
    /**
     * @param  array<string, int>  $extras  extra code => quantity
     */
    public function __construct(
        public ServiceType $service,
        public int $vehicleTypeId,
        public Place $pickup,
        public DateTimeImmutable $pickupAt,
        public ?Place $dropoff = null,
        public int $hours = 0,
        public bool $returnJourney = false,
        public ?DateTimeImmutable $returnAt = null,
        public array $extras = [],
        public int $extraStops = 0,
        public ?string $promoCode = null,
        public ?int $partnerId = null,
        public int $passengers = 1,
        public int $luggage = 0,
    ) {
        if ($service === ServiceType::Transfer && $dropoff === null) {
            throw new InvalidArgumentException('A transfer needs a drop-off.');
        }

        if ($service === ServiceType::Hourly && $hours < 1) {
            throw new InvalidArgumentException('Hourly hire needs a number of hours.');
        }

        if ($returnJourney && $returnAt !== null && $returnAt <= $pickupAt) {
            throw new InvalidArgumentException('The return pick-up must be after the outward pick-up.');
        }

        foreach ($extras as $code => $qty) {
            if (! is_string($code) || $qty < 0) {
                throw new InvalidArgumentException('Extras must be code => non-negative quantity.');
            }
        }
    }

    public function withPromo(?string $code): self
    {
        return new self(
            $this->service, $this->vehicleTypeId, $this->pickup, $this->pickupAt, $this->dropoff,
            $this->hours, $this->returnJourney, $this->returnAt, $this->extras, $this->extraStops,
            $code, $this->partnerId, $this->passengers, $this->luggage,
        );
    }

    public function withVehicle(int $vehicleTypeId): self
    {
        return new self(
            $this->service, $vehicleTypeId, $this->pickup, $this->pickupAt, $this->dropoff,
            $this->hours, $this->returnJourney, $this->returnAt, $this->extras, $this->extraStops,
            $this->promoCode, $this->partnerId, $this->passengers, $this->luggage,
        );
    }
}
