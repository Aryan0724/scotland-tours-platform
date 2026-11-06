<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('marketing.google_analytics_id', null);
        $this->migrator->add('marketing.google_ads_id', null);
        $this->migrator->add('marketing.meta_pixel_id', null);
        $this->migrator->add('marketing.cookie_banner_enabled', true);
    }
};
