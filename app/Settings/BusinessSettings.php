<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Business details shown on invoices, emails and the website. */
class BusinessSettings extends Settings
{
    public string $name;

    public ?string $legal_name;

    public string $address;

    public string $phone;

    public string $email;

    public ?string $vat_number;

    public bool $vat_registered;

    public bool $prices_include_vat;

    public int $vat_rate_bps;

    public string $website_url;

    public ?string $phv_operator_licence;

    public ?string $licensing_authority;

    public string $support_hours;

    public ?string $whatsapp_number;

    public ?string $logo_path;

    public ?string $favicon_path;

    public ?string $facebook_url;

    public ?string $instagram_url;

    public ?string $linkedin_url;

    public ?string $x_url;

    public static function group(): string
    {
        return 'business';
    }
}
