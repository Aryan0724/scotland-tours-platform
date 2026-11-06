<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('notifications.alert_emails', []);
        $this->migrator->add('notifications.sms_enabled', true);
        $this->migrator->add('notifications.whatsapp_enabled', false);
        $this->migrator->add('notifications.alert_on_new_booking', true);
        $this->migrator->add('notifications.alert_on_new_lead', true);
        $this->migrator->add('notifications.alert_on_unassigned_job', true);
        $this->migrator->add('notifications.unassigned_alert_hours_before', 12);
        $this->migrator->add('notifications.document_reminder_days', [30, 7]);
    }
};
