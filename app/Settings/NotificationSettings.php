<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Who gets internal alerts and which channels are switched on. */
class NotificationSettings extends Settings
{
    /** @var list<string> */
    public array $alert_emails;

    public bool $sms_enabled;

    public bool $whatsapp_enabled;

    public bool $push_enabled;

    public bool $alert_on_new_booking;

    public bool $alert_on_new_lead;

    public bool $alert_on_unassigned_job;

    public int $unassigned_alert_hours_before;

    /** @var list<int> */
    public array $document_reminder_days;

    public static function group(): string
    {
        return 'notifications';
    }
}
