<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Infrastructure;

use App\Domain\Catalog\Models\Location;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Turns what a customer types ("Balmoral", "EH2 2EQ", "12 Royal Terrace") into places the
 * pricing engine understands: a known location, or an address with coordinates.
 * Known places come first. Addresses use Google Geocoding when a key is set, otherwise
 * UK postcodes are looked up on postcodes.io (free, no key).
 */
final readonly class PlaceSearch
{
    public function __construct(private Http $http) {}

    /** @return list<array{label: string, location_id: ?int, address: ?string, postcode: ?string, latitude: float, longitude: float, type: string}> */
    public function search(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }

        $known = Location::query()->where('is_active', true)
            ->where(fn ($q) => $q->where('name', 'like', '%'.$query.'%')->orWhereRaw('UPPER(code) = ?', [strtoupper($query)])->orWhere('postcode', 'like', $query.'%'))
            ->orderByRaw('CASE WHEN UPPER(code) = ? THEN 0 ELSE 1 END', [strtoupper($query)])->orderBy('name')->limit(6)->get()
            ->map(fn (Location $l): array => [
                'label' => $l->name, 'location_id' => $l->id, 'address' => $l->address, 'postcode' => $l->postcode,
                'latitude' => (float) $l->latitude, 'longitude' => (float) $l->longitude, 'type' => $l->type->value,
            ])->all();

        if (count($known) >= 3 || mb_strlen($query) < 4) {
            return $known;
        }

        $cacheKey = 'places:'.md5(mb_strtolower($query));
        $geocoded = Cache::get($cacheKey);
        if (! is_array($geocoded)) {
            $geocoded = $this->geocode($query);
            if ($geocoded !== []) {
                Cache::put($cacheKey, $geocoded, now()->addDay());
            }
        }

        return [...$known, ...$geocoded];
    }

    /** @return list<array<string, mixed>> */
    private function geocode(string $query): array
    {
        $key = config('scotland.maps.google_api_key');

        try {
            if ($key) {
                $results = $this->http->timeout(5)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $query, 'region' => 'gb', 'components' => 'country:GB', 'key' => $key,
                ])->json('results') ?? [];

                return collect($results)->take(5)->map(function (array $r): array {
                    $postcode = collect($r['address_components'] ?? [])->first(fn ($c) => in_array('postal_code', $c['types'] ?? [], true))['long_name'] ?? null;

                    return ['label' => $r['formatted_address'], 'location_id' => null, 'address' => $r['formatted_address'], 'postcode' => $postcode,
                        'latitude' => (float) $r['geometry']['location']['lat'], 'longitude' => (float) $r['geometry']['location']['lng'], 'type' => 'address'];
                })->all();
            }

            if (preg_match('/^[A-Z]{1,2}\d[A-Z\d]?\s*\d[A-Z]{2}$/i', $query)) {
                $r = $this->http->timeout(5)->get('https://api.postcodes.io/postcodes/'.rawurlencode($query))->json('result');
                if ($r) {
                    $label = trim(($r['postcode'] ?? $query).', '.($r['admin_district'] ?? ''), ', ');

                    return [['label' => $label, 'location_id' => null, 'address' => $label, 'postcode' => $r['postcode'] ?? $query,
                        'latitude' => (float) $r['latitude'], 'longitude' => (float) $r['longitude'], 'type' => 'postcode']];
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return [];
    }
}
