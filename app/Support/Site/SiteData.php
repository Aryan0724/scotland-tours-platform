<?php

declare(strict_types=1);

namespace App\Support\Site;

use App\Domain\Catalog\Models\RouteFare;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Review;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Pricing\Engine\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Read-only data the website's blocks need: fares, routes, reviews and page links.
 * Scalar results are cached briefly (keyed on the pricing and content versions); anything
 * holding model objects is not, because Laravel 13's cache won't unserialize objects.
 */
final class SiteData
{
    /** @return Collection<int, VehicleType> */
    public static function vehicleTypes(): Collection
    {
        // Not cached: Laravel 13's cache refuses to unserialize model objects (cache.serializable_classes).
        return VehicleType::query()->where('is_bookable', true)->orderBy('sort_order')->get();
    }

    /**
     * Rows for a fares table: one per route, with a fare per bookable car type.
     *
     * @param  list<int>  $routeIds
     * @return list<array{route: TransferRoute, label: string, minutes: ?int, fares: array<int, ?string>, page_url: ?string}>
     */
    public static function fareRows(array $routeIds): array
    {
        if ($routeIds === []) {
            return [];
        }

        // Not cached: rows hold model objects, which Laravel 13's cache won't unserialize.
        return (function () use ($routeIds): array {
            $routes = TransferRoute::query()->whereIn('id', $routeIds)->where('is_active', true)
                ->with(['fares', 'pickupLocation', 'pickupZone', 'dropoffLocation', 'dropoffZone'])->get()
                ->sortBy(fn (TransferRoute $r): int => array_search($r->id, $routeIds, true));
            $pages = self::routePageUrls();

            return $routes->map(fn (TransferRoute $r): array => [
                'route' => $r,
                'label' => $r->pickupLabel().' to '.$r->dropoffLabel(),
                'minutes' => $r->minutes,
                'fares' => $r->fares->mapWithKeys(fn (RouteFare $f): array => [$f->vehicle_type_id => Money::pence($f->one_way_pence)->format()])->all(),
                'page_url' => $pages[$r->id] ?? null,
            ])->values()->all();
        })();
    }

    /** Lowest fixed fare on a route, as "£35". */
    public static function fromPrice(int $routeId): ?string
    {
        $pence = Cache::remember(self::key("from:{$routeId}"), 600, fn () => RouteFare::query()->where('route_id', $routeId)->min('one_way_pence'));

        return $pence !== null ? Money::pence((int) $pence)->format() : null;
    }

    /** @return list<int> active routes that start (or, if two-way, end) at a place */
    public static function routeIdsForLocation(int $locationId): array
    {
        return TransferRoute::query()->where('is_active', true)->where('show_on_website', true)
            ->where(fn ($q) => $q->where('pickup_location_id', $locationId)
                ->orWhere(fn ($q) => $q->where('bidirectional', true)->where('dropoff_location_id', $locationId)))
            ->orderBy('sort_order')->pluck('id')->all();
    }

    /** @return array<int, string> route id => URL of its published route page */
    public static function routePageUrls(): array
    {
        return Cache::remember(self::key('route-pages'), 600, fn () => Page::query()->published()->whereNotNull('route_id')->get()
            ->mapWithKeys(fn (Page $p): array => [$p->route_id => $p->getUrl()])->all());
    }

    /** @return Collection<int, Review> */
    public static function reviews(int $count, int $minimumRating): Collection
    {
        return Review::query()->where('is_published', true)->where('rating', '>=', $minimumRating)
            ->latest('reviewed_on')->latest()->limit($count)->get();
    }

    /** Facts from a tour page's "tour facts" block, for listings. @return array<string, mixed> */
    public static function tourFacts(Page $page): array
    {
        foreach ($page->blocks ?? [] as $block) {
            if (($block['type'] ?? null) === 'tour_facts') {
                return $block['data'] ?? [];
            }
        }

        return [];
    }

    public static function imageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            $full = public_path($path);
            $version = is_file($full) ? '?v='.filemtime($full) : '';

            return asset($path).$version;
        }

        $clean = ltrim($path, '/');
        $storageFull = storage_path('app/public/'.$clean);
        $version = is_file($storageFull) ? '?v='.filemtime($storageFull) : '';

        return asset('storage/'.$clean).$version;
    }

    /** Resolved image URL for a bookable vehicle class (admin upload, fleet photo, or default). */
    public static function vehicleTypeImageUrl(VehicleType $type): ?string
    {
        if (filled($type->image_path)) {
            return self::imageUrl($type->image_path);
        }

        $admin = self::adminFleetImages();
        $code = strtolower((string) $type->code);
        if (isset($admin['types'][$code])) {
            return $admin['types'][$code];
        }

        $fallback = match ($code) {
            'saloon' => 'images/landing/fleet-eclass.jpg',
            'executive' => 'images/landing/fleet-sclass.jpg',
            'mpv', 'minibus' => 'images/landing/fleet-vclass.jpg',
            'suv', 'range-rover' => 'images/landing/fleet-rangerover.jpg',
            default => null,
        };

        return $fallback !== null ? self::imageUrl($fallback) : null;
    }

    /**
     * Resolves a fleet card image, letting page-specific uploads win while propagating
     * admin updates made in Vehicle types or Fleet vehicles to default fleet cards.
     */
    public static function fleetImageUrl(?string $configuredImage, ?string $title = null, ?string $tag = null): ?string
    {
        $configured = filled($configuredImage) ? $configuredImage : null;
        if ($configured !== null && ! str_starts_with($configured, 'images/')) {
            return self::imageUrl($configured);
        }

        $admin = self::adminFleetImages();
        $haystack = strtolower(trim(($title ?? '').' '.($tag ?? '')));
        $code = self::matchFleetCardCode($configured, $haystack);

        if ($code !== null && isset($admin['explicitTypes'][$code])) {
            return $admin['explicitTypes'][$code];
        }

        foreach ($admin['vehicles'] as $vehicle) {
            if ($vehicle['model'] !== '' && str_contains($haystack, $vehicle['model'])) {
                return $vehicle['url'];
            }
        }

        if ($code !== null && isset($admin['types'][$code])) {
            return $admin['types'][$code];
        }

        $defaultFleet = match ($code) {
            'saloon' => 'images/landing/fleet-eclass.jpg',
            'executive' => 'images/landing/fleet-sclass.jpg',
            'mpv', 'minibus' => 'images/landing/fleet-vclass.jpg',
            'suv' => 'images/landing/fleet-rangerover.jpg',
            default => null,
        };

        return self::imageUrl($defaultFleet ?? $configured);
    }

    /** @return array{explicitTypes: array<string, string>, types: array<string, string>, vehicles: list<array{model: string, url: string}>} */
    private static function adminFleetImages(): array
    {
        return Cache::remember(self::key('fleet-images'), 600, static function (): array {
            $explicitTypes = [];
            $types = [];
            $vehicles = [];

            foreach (VehicleType::query()->orderBy('sort_order')->get() as $vt) {
                if (filled($vt->image_path)) {
                    $url = self::imageUrl($vt->image_path);
                    if ($url !== null) {
                        $code = strtolower((string) $vt->code);
                        $explicitTypes[$code] = $url;
                        $types[$code] = $url;
                    }
                }
            }

            $fleet = Vehicle::query()->with(['media', 'vehicleType'])->orderBy('id')->get();
            foreach ($fleet as $vehicle) {
                $photoUrl = $vehicle->getFirstMediaUrl('photos');
                if ($photoUrl === '') {
                    continue;
                }

                $model = strtolower(trim((string) $vehicle->model));
                if ($model !== '') {
                    $vehicles[] = ['model' => $model, 'url' => $photoUrl];
                }

                $vtCode = $vehicle->vehicleType !== null ? strtolower((string) $vehicle->vehicleType->code) : null;
                if ($vtCode !== null && ! isset($types[$vtCode])) {
                    $types[$vtCode] = $photoUrl;
                }
            }

            return ['explicitTypes' => $explicitTypes, 'types' => $types, 'vehicles' => $vehicles];
        });
    }

    private static function matchFleetCardCode(?string $configured, string $haystack): ?string
    {
        if (str_contains($haystack, 's-class') || str_contains($haystack, 'first class') || $configured === 'images/landing/fleet-sclass.jpg') {
            return 'executive';
        }
        if (str_contains($haystack, 'e-class') || $configured === 'images/landing/fleet-eclass.jpg') {
            return 'saloon';
        }
        if (str_contains($haystack, 'v-class') || str_contains($haystack, 'mpv') || $configured === 'images/landing/fleet-vclass.jpg') {
            return 'mpv';
        }
        if (str_contains($haystack, 'minibus') || str_contains($haystack, 'sprinter')) {
            return 'minibus';
        }
        if (str_contains($haystack, 'range rover') || str_contains($haystack, 'suv') || $configured === 'images/landing/fleet-rangerover.jpg') {
            return 'suv';
        }

        return null;
    }

    private static function key(string $suffix): string
    {
        return 'site:v'.Cache::get('pricing:catalogue:version', 1).':'.Cache::get('site:content-version', 1).':'.$suffix;
    }
}
