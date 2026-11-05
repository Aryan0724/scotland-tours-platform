<?php

declare(strict_types=1);

namespace App\Domain\Booking\Data;

use App\Domain\Pricing\Engine\ServiceType;
use Carbon\CarbonImmutable;

/**
 * A journey as entered on the website, in an app or by staff, before it is priced.
 * Each end is either a known location id or an address with coordinates.
 */
final readonly class JourneyData
{
    /**
     * @param  array{location_id?: ?int, address?: ?string, latitude?: ?float, longitude?: ?float, postcode?: ?string}  $pickup
     * @param  array{location_id?: ?int, address?: ?string, latitude?: ?float, longitude?: ?float, postcode?: ?string}|null  $dropoff
     * @param  array<string, int>  $extras
     */
    public function __construct(
        public ServiceType $service,
        public int $vehicleTypeId,
        public array $pickup,
        public ?array $dropoff,
        public CarbonImmutable $pickupAt,
        public int $passengers = 1,
        public int $luggage = 0,
        public int $hours = 0,
        public bool $returnJourney = false,
        public ?CarbonImmutable $returnAt = null,
        public array $extras = [],
        public int $extraStops = 0,
        public ?string $promoCode = null,
        public ?int $partnerId = null,
        public ?string $flightNumber = null,
        public ?string $returnFlightNumber = null,
    ) {
    }

    /** @param array<string, mixed> $input validated request data */
    public static function fromArray(array $input): self
    {
        return new self(
            service: ServiceType::from($input['service'] ?? 'transfer'),
            vehicleTypeId: (int) $input['vehicle_type_id'],
            pickup: $input['pickup'],
            dropoff: $input['dropoff'] ?? null,
            pickupAt: self::ukTime($input['pickup_at']),
            passengers: (int) ($input['passengers'] ?? 1),
            luggage: (int) ($input['luggage'] ?? 0),
            hours: (int) ($input['hours'] ?? 0),
            returnJourney: (bool) ($input['return_journey'] ?? false),
            returnAt: isset($input['return_at']) ? self::ukTime($input['return_at']) : null,
            extras: array_map('intval', $input['extras'] ?? []),
            extraStops: (int) ($input['extra_stops'] ?? 0),
            promoCode: $input['promo_code'] ?? null,
            partnerId: isset($input['partner_id']) ? (int) $input['partner_id'] : null,
            flightNumber: isset($input['flight_number']) ? strtoupper(str_replace(' ', '', (string) $input['flight_number'])) : null,
            returnFlightNumber: isset($input['return_flight_number']) ? strtoupper(str_replace(' ', '', (string) $input['return_flight_number'])) : null,
        );
    }

    /**
     * Pick-up times are business (UK) time. A time without an offset is read as UK time; a time
     * with an offset (an app in another zone) is converted, so surcharges such as night rates
     * always use the UK clock.
     */
    private static function ukTime(mixed $value): CarbonImmutable
    {
        $tz = (string) config('app.timezone');

        return CarbonImmutable::parse((string) $value, $tz)->setTimezone($tz);
    }
}
