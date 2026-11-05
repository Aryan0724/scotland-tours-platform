<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Legal page content shown on the website. */
class LegalSettings extends Settings
{
    public string $terms;

    public string $privacy_policy;

    public string $cookie_policy;

    public static function group(): string
    {
        return 'legal';
    }
}
