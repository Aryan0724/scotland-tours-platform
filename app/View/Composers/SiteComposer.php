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

        $whatsapp = filled($business?->whatsapp_number) ? $business->whatsapp_number : ($business === null ? '+44 7700 900123' : null);
        $whatsappClean = $whatsapp !== null ? preg_replace('/[^0-9]/', '', $whatsapp) : '';

        $versionedPublicUrl = static function (string $relativePath, bool $fromStorage = false): string {
            $diskPath = $fromStorage ? storage_path('app/public/'.$relativePath) : public_path($relativePath);
            $assetPath = $fromStorage ? 'storage/'.$relativePath : $relativePath;
            $version = is_file($diskPath) ? '?v='.filemtime($diskPath) : '';

            return asset($assetPath).$version;
        };

        return [
            'site' => [
                'name' => $business?->name ?? config('app.name'),
                'phone' => $business?->phone,
                'whatsapp' => $whatsapp,
                'whatsapp_clean' => $whatsappClean !== '' ? $whatsappClean : null,
                'email' => $business?->email,
                'address' => $business?->address,
                'licence' => $business?->phv_operator_licence,
                'authority' => $business?->licensing_authority,
                'hours' => $business?->support_hours,
                'logo_url' => filled($business?->logo_path) ? $versionedPublicUrl((string) $business->logo_path, true) : null,
                'favicon_url' => filled($business?->favicon_path) ? $versionedPublicUrl((string) $business->favicon_path, true) : $versionedPublicUrl('images/favicon.png'),
                'social' => array_filter([
                    'instagram' => $business?->instagram_url,
                    'facebook' => $business?->facebook_url,
                    'linkedin' => $business?->linkedin_url,
                    'x' => $business?->x_url,
                ]),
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
