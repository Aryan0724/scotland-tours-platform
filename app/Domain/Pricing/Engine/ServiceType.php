<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

enum ServiceType: string
{
    case Transfer = 'transfer';
    case Hourly = 'hourly';
    case Tour = 'tour';
}
