<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('business.whatsapp_number', '+44 7700 900123');
        $this->migrator->add('business.logo_path', null);
        $this->migrator->add('business.favicon_path', null);
        $this->migrator->add('business.facebook_url', null);
        $this->migrator->add('business.instagram_url', null);
        $this->migrator->add('business.linkedin_url', null);
        $this->migrator->add('business.x_url', null);
    }
};
