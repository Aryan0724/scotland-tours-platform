<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Time-based cancellation rules and refund percentages. */
class CancellationSettings extends Settings
{
    /**
     * Refund tiers. Typed for PHPStan only: spatie/laravel-settings reads the var tag and cannot cast
     * an array of arrays, so the native array type is what it sees.
     *
     * @phpstan-var list<array{hours_before: int, refund_bps: int}>
     */
    public array $rules;

    public bool $refunds_need_approval;

    public static function group(): string
    {
        return 'cancellation';
    }
}
