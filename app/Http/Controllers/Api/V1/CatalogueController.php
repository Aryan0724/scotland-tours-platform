<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Content\Models\Banner;
use App\Domain\Pricing\Engine\Money;
use App\Domain\Pricing\Infrastructure\PricingCache;
use App\Domain\Pricing\Models\Extra;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Resources\VehicleTypeResource;
use App\Settings\BusinessSettings;
use App\Settings\MarketingSettings;
use App\Settings\PaymentSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Everything the booking form needs in one cached call: cars, extras, known places,
 * payment options, business details and the announcement bar.
 */
final class CatalogueController extends BaseApiController
{
    public function __invoke(BusinessSettings $business, PaymentSettings $payments, MarketingSettings $marketing, PricingCache $pricingCache): JsonResponse
    {
        // Keyed on the pricing version, so a change to cars, extras or places shows at once.
        $data = Cache::remember('api:catalogue:v'.$pricingCache->version(), now()->addMinutes(10), fn (): array => [
            'vehicle_types' => VehicleTypeResource::collection(VehicleType::query()->where('is_bookable', true)->orderBy('sort_order')->get())->resolve(),
            'extras' => Extra::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn (Extra $e): array => [
                'code' => $e->code,
                'name' => $e->name,
                'description' => $e->description,
                'price' => ['pence' => $e->price_pence, 'formatted' => Money::pence($e->price_pence)->format()],
                'per_leg' => $e->per_leg,
                'airport_pickup_only' => $e->airport_pickup_only,
                'free_on_airport_pickup' => $e->free_on_airport_pickup,
                'max_quantity' => $e->max_quantity,
            ])->all(),
            'locations' => Location::query()->where('is_active', true)->where('show_on_website', true)->orderBy('type')->orderBy('name')->get()->map(fn (Location $l): array => [
                'id' => $l->id,
                'type' => $l->type->value,
                'name' => $l->name,
                'code' => $l->code,
                'latitude' => (float) $l->latitude,
                'longitude' => (float) $l->longitude,
                'meeting_point' => $l->meeting_point,
            ])->all(),
        ]);

        $banner = Banner::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->latest()->first(['message', 'link_url']);

        return response()->json([
            ...$data,
            'payment_methods' => $payments->accepted_methods,
            'business' => [
                'name' => $business->name,
                'phone' => $business->phone,
                'email' => $business->email,
                'address' => $business->address,
                'support_hours' => $business->support_hours,
                'phv_operator_licence' => $business->phv_operator_licence,
                'licensing_authority' => $business->licensing_authority,
                'prices_include_vat' => $business->prices_include_vat,
            ],
            'tracking' => [
                'google_analytics_id' => $marketing->google_analytics_id,
                'google_ads_id' => $marketing->google_ads_id,
                'meta_pixel_id' => $marketing->meta_pixel_id,
                'cookie_banner' => $marketing->cookie_banner_enabled,
            ],
            'banner' => $banner,
        ]);
    }
}
