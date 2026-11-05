<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('legal.terms', '');
        $this->migrator->add('legal.privacy_policy', '');
        $this->migrator->add('legal.cookie_policy', '');
    }
};
