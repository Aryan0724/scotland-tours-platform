<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Exceptions;

use DomainException;

/** Thrown when a journey cannot be priced automatically and needs a manual quote. */
final class UnquotableJourney extends DomainException
{
    public static function noRateForVehicle(int $vehicleTypeId): self
    {
        return new self("No rate is set up for vehicle type {$vehicleTypeId}.");
    }

    public static function distanceUnavailable(): self
    {
        return new self('We could not work out the distance for this journey.');
    }

    public static function partnerUnavailable(string $name): self
    {
        return new self("Bookings for {$name} are on hold. Please contact the booking desk.");
    }
}
