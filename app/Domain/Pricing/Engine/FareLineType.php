<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

enum FareLineType: string
{
    case FixedFare = 'fixed_fare';
    case DistanceFare = 'distance_fare';
    case StartingFee = 'starting_fee';
    case MinimumFareTopUp = 'minimum_fare_top_up';
    case Hourly = 'hourly';
    case Surcharge = 'surcharge';
    case ReturnLeg = 'return_leg';
    case Extra = 'extra';
    case ExtraStop = 'extra_stop';
    case PartnerDiscount = 'partner_discount';
    case Promo = 'promo';
    case Tax = 'tax';
}
