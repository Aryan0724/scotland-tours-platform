<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Time-based cancellation rules and refund percentages. */
class CancellationSettings extends Settings
{
    /** @var list<array{hours_before: int, refund_bps: int}> */
    public array $rules;

    public bool $refunds_need_approval;

    public static function group(): string
    {
        return 'cancellation';
    }
}
