<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

enum AdjustmentKind: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
