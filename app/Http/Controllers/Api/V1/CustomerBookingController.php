<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Models\Booking;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Resources\BookingResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** "My trips" in the customer app. */
final class CustomerBookingController extends BaseApiController
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $customer = $request->user()->customer;
        abort_if($customer === null, 404);

        $when = $request->query('when', 'upcoming');

        $bookings = Booking::query()
            ->where('customer_id', $customer->id)
            ->whereNull('return_of_id')
            ->with(['vehicleType', 'driver', 'vehicle', 'returnLeg.vehicleType', 'returnLeg.driver', 'returnLeg.vehicle'])
            ->when($when === 'past', fn ($q) => $q->where('pickup_at', '<', now())->latest('pickup_at'))
            ->when($when !== 'past', fn ($q) => $q->where('pickup_at', '>=', now()->subHours(6))->oldest('pickup_at'))
            ->paginate(20);

        return BookingResource::collection($bookings);
    }
}
