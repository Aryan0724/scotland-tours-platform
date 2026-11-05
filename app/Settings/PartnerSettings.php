<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Defaults for new hotel and partner accounts. */
class PartnerSettings extends Settings
{
    public int $default_commission_bps;

    public int $default_payment_terms_days;

    public int $statement_day_of_month;

    public int $overdue_hold_after_days;

    public static function group(): string
    {
        return 'partners';
    }
}
