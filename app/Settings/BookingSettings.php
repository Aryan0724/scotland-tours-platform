<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Booking rules: notice, limits, waiting time and dispatch. */
class BookingSettings extends Settings
{
    public int $minimum_notice_minutes;

    public int $maximum_passengers;

    /** @var list<string> */
    public array $instant_services;

    public int $free_waiting_minutes_airport;

    public int $free_waiting_minutes_other;

    public int $waiting_block_minutes;

    public int $waiting_block_pence;

    public int $extra_stop_pence;

    public int $return_leg_discount_bps;

    public int $dispatch_buffer_minutes;

    public int $reminder_hours_before;

    public bool $hold_unpaid_bookings_as_pending;

    public static function group(): string
    {
        return 'booking';
    }
}
