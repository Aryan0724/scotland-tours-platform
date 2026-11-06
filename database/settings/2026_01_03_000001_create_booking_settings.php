<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('booking.minimum_notice_minutes', 180);
        $this->migrator->add('booking.maximum_passengers', 16);
        $this->migrator->add('booking.instant_services', ['transfer', 'hourly']);
        $this->migrator->add('booking.free_waiting_minutes_airport', 60);
        $this->migrator->add('booking.free_waiting_minutes_other', 15);
        $this->migrator->add('booking.waiting_block_minutes', 15);
        $this->migrator->add('booking.waiting_block_pence', 1000);
        $this->migrator->add('booking.extra_stop_pence', 1000);
        $this->migrator->add('booking.return_leg_discount_bps', 1000);
        $this->migrator->add('booking.dispatch_buffer_minutes', 30);
        $this->migrator->add('booking.reminder_hours_before', 24);
        $this->migrator->add('booking.hold_unpaid_bookings_as_pending', true);
    }
};
