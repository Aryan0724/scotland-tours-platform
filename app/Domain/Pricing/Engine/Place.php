<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

/**
 * A pickup or drop-off point as the pricing engine sees it.
 *
 * A place is either a known location (airport, station, hotel), a zone (a group of
 * addresses sharing one fare) or a free address with coordinates. Known locations
 * may belong to a zone, which is how a hotel inherits its zone's fixed fares.
 */
final readonly class Place
{
    public function __construct(
        public PlaceKind $kind,
        public string $label,
        public ?int $locationId = null,
        public ?int $zoneId = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {
    }

    public static function location(int $locationId, string $label, PlaceKind $kind, ?int $zoneId = null, ?float $lat = null, ?float $lng = null): self
    {
        return new self($kind, $label, $locationId, $zoneId, $lat, $lng);
    }

    public static function zone(int $zoneId, string $label, ?float $lat = null, ?float $lng = null): self
    {
        return new self(PlaceKind::Zone, $label, null, $zoneId, $lat, $lng);
    }

    public static function address(string $label, float $lat, float $lng, ?int $zoneId = null): self
    {
        return new self(PlaceKind::Address, $label, null, $zoneId, $lat, $lng);
    }

    public function isAirport(): bool
    {
        return $this->kind === PlaceKind::Airport;
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Keys used to look up fixed-fare routes, most specific first:
     * the exact location, then the zone it sits in.
     *
     * @return list<string>
     */
    public function routeKeys(): array
    {
        $keys = [];

        if ($this->locationId !== null) {
            $keys[] = 'location:'.$this->locationId;
        }

        if ($this->zoneId !== null) {
            $keys[] = 'zone:'.$this->zoneId;
        }

        return $keys;
    }
}
