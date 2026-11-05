<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

use App\Domain\Pricing\Engine\Rules\Leg;

/**
 * Road distance and time between two places. Production uses the Google Routes API;
 * a straight-line estimate is available as a fallback and for tests.
 */
interface DistanceCalculator
{
    public function between(Place $from, Place $to, \DateTimeImmutable $departAt): ?Leg;
}
