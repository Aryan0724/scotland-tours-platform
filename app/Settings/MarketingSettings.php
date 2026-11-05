<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Analytics, ad tracking and cookie consent. */
class MarketingSettings extends Settings
{
    public ?string $google_analytics_id;

    public ?string $google_ads_id;

    public ?string $meta_pixel_id;

    public bool $cookie_banner_enabled;

    public static function group(): string
    {
        return 'marketing';
    }
}
