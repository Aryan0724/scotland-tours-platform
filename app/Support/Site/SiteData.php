<?php

declare(strict_types=1);

namespace App\Support\Site;

use App\Domain\Catalog\Models\RouteFare;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Review;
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

        return asset('storage/'.ltrim($path, '/'));
    }

    private static function key(string $suffix): string
    {
        return 'site:v'.Cache::get('pricing:catalogue:version', 1).':'.Cache::get('site:content-version', 1).':'.$suffix;
    }
}
