<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Payment gateway and accepted methods. */
class PaymentSettings extends Settings
{
    public string $gateway;

    /** @var list<string> */
    public array $accepted_methods;

    public bool $require_full_payment;

    public int $deposit_bps;

    public int $payment_link_valid_hours;

    public static function group(): string
    {
        return 'payments';
    }
}
