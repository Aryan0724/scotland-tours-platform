<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Infrastructure;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\Zone;
use App\Domain\Pricing\Engine\Place;
use App\Domain\Pricing\Engine\PlaceKind;

/**
 * Turns what the customer entered (a known location, or an address with coordinates
 * from Google Places) into a pricing Place, including which fare zone it falls in.
 */
final class PlaceResolver
{
    public function fromLocation(Location $location): Place
    {
        return Place::location(
            $location->id,
            $location->name,
            PlaceKind::from($location->type->value),
            $location->zone_id,
            $location->latitude,
            $location->longitude,
        );
    }

    public function fromAddress(string $address, float $latitude, float $longitude, ?string $postcode = null): Place
    {
        return Place::address($address, $latitude, $longitude, $this->zoneFor($latitude, $longitude, $postcode)?->id);
    }

    /**
     * @param  array{location_id?: int|null, address?: string|null, latitude?: float|null, longitude?: float|null, postcode?: string|null}  $input
     */
    public function resolve(array $input): ?Place
    {
        if (! empty($input['location_id'])) {
            $location = Location::query()->where('is_active', true)->find($input['location_id']);

            return $location ? $this->fromLocation($location) : null;
        }

        if (isset($input['latitude'], $input['longitude'])) {
            return $this->fromAddress((string) ($input['address'] ?? ''), (float) $input['latitude'], (float) $input['longitude'], $input['postcode'] ?? null);
        }

        return null;
    }

    /**
     * A zone matches by postcode prefix first (most reliable), then by distance from
     * its centre within its radius. The closest matching zone wins.
     */
    public function zoneFor(float $latitude, float $longitude, ?string $postcode = null): ?Zone
    {
        $zones = Zone::query()->where('is_active', true)->get();

        if ($postcode !== null && $postcode !== '') {
            $normalised = strtoupper(str_replace(' ', '', $postcode));
            foreach ($zones as $zone) {
                foreach ($zone->postcode_prefixes ?? [] as $prefix) {
                    if (str_starts_with($normalised, strtoupper(str_replace(' ', '', (string) $prefix)))) {
                        return $zone;
                    }
                }
            }
        }

        $best = null;
        $bestDistance = PHP_FLOAT_MAX;
        foreach ($zones as $zone) {
            if ($zone->latitude === null || $zone->radius_metres === null) {
                continue;
            }

            $distance = $this->metres($latitude, $longitude, $zone->latitude, $zone->longitude);
            if ($distance <= $zone->radius_metres && $distance < $bestDistance) {
                $best = $zone;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    private function metres(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rad = M_PI / 180;
        $a = sin(($lat2 - $lat1) * $rad / 2) ** 2 + cos($lat1 * $rad) * cos($lat2 * $rad) * sin(($lng2 - $lng1) * $rad / 2) ** 2;

        return 2 * 6_371_000 * asin(min(1.0, sqrt($a)));
    }
}
