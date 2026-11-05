<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Domain\Content\Models\Banner;
use App\Settings\BusinessSettings;
use App\Settings\MarketingSettings;
use Datlechin\FilamentMenuBuilder\Models\Menu;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

/** Shared data for every public page: business details, menus, banner and tracking IDs. Bound as scoped in CmsServiceProvider. */
final class SiteComposer
{
    /** @var array<string, mixed>|null loaded once per request (the composer is a scoped binding) */
    private ?array $shared = null;

    public function compose(View $view): void
    {
        $view->with($this->shared ??= $this->load());
    }

    /** @return array<string, mixed> */
    private function load(): array
    {
        try {
            $business = app(BusinessSettings::class);
            $marketing = app(MarketingSettings::class);
        } catch (Throwable) {
            $business = null; // settings not migrated yet
            $marketing = null;
        }

        $menu = static function (string $location) {
            try {
                return Menu::location($location)?->tree();
            } catch (Throwable) {
                return null;
            }
        };

        // Cached as an array: Laravel 13's cache won't unserialize model objects.
        $banner = Cache::remember('site:banner', 60, fn () => Banner::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->latest()->first(['message', 'link_url'])?->only(['message', 'link_url']));
        $banner = $banner ? (object) $banner : null;

        return [
            'site' => [
                'name' => $business?->name ?? config('app.name'),
                'phone' => $business?->phone,
                'email' => $business?->email,
                'address' => $business?->address,
                'licence' => $business?->phv_operator_licence,
                'authority' => $business?->licensing_authority,
                'hours' => $business?->support_hours,
            ],
            'tracking' => [
                'ga' => $marketing?->google_analytics_id,
                'ads' => $marketing?->google_ads_id,
                'pixel' => $marketing?->meta_pixel_id,
                'consent' => $marketing?->cookie_banner_enabled ?? true,
            ],
            'menus' => [
                'header' => $menu('header'),
                'footer_services' => $menu('footer_services'),
                'footer_company' => $menu('footer_company'),
                'footer_legal' => $menu('footer_legal'),
            ],
            'banner' => $banner,
        ];
    }
}
