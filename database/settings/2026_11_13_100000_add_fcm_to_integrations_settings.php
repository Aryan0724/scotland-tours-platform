<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.fcm_provider', 'log');
        $this->migrator->add('integrations.fcm_project_id', null);
        $this->migrator->addEncrypted('integrations.fcm_credentials_json', null);
    }
};
