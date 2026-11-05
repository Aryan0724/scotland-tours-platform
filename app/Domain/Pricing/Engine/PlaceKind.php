<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

enum PlaceKind: string
{
    case Airport = 'airport';
    case Station = 'station';
    case City = 'city';
    case Hotel = 'hotel';
    case Venue = 'venue';
    case Destination = 'destination';
    case Zone = 'zone';
    case Address = 'address';
}
