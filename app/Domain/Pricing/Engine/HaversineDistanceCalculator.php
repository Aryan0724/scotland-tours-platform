<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

use App\Domain\Pricing\Engine\Rules\Leg;

/**
 * Straight-line distance multiplied by a road factor. Used when the maps API is
 * unavailable and in tests. Never the primary source in production.
 */
final readonly class HaversineDistanceCalculator implements DistanceCalculator
{
    public function __construct(
        private float $roadFactor = 1.3,
        private float $averageMph = 40.0,
        private int $bufferMinutes = 8,
    ) {
    }

    public function between(Place $from, Place $to, \DateTimeImmutable $departAt): ?Leg
    {
        if (! $from->hasCoordinates() || ! $to->hasCoordinates()) {
            return null;
        }

        $earthMiles = 3958.8;
        $rad = M_PI / 180;
        $dLat = ($to->latitude - $from->latitude) * $rad;
        $dLng = ($to->longitude - $from->longitude) * $rad;
        $a = sin($dLat / 2) ** 2 + cos($from->latitude * $rad) * cos($to->latitude * $rad) * sin($dLng / 2) ** 2;
        $straight = 2 * $earthMiles * asin(min(1.0, sqrt($a)));
        $miles = round($straight * $this->roadFactor, 1);

        return new Leg($miles, (int) round($miles / $this->averageMph * 60) + $this->bufferMinutes);
    }
}
