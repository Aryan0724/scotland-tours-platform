<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Actions\TransitionBooking;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Operations\Support\DriverPresence;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\DriverStatusRequest;
use App\Http\Resources\DriverJobResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The driver app: today's and upcoming jobs, accept or decline, and trip status updates
 * (on the way, arrived, passenger on board, completed). Drivers only see their own jobs
 * and can only make the moves BookingStatus::driverMayMoveTo() allows.
 */
final class DriverJobController extends BaseApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $driver = $this->driver($request);

        $jobs = Booking::query()
            ->where('driver_id', $driver->id)
            ->whereIn('status', [BookingStatus::Assigned, BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress])
            ->with(['customer', 'vehicleType', 'pickupLocation'])
            ->orderBy('pickup_at')
            ->limit(50)
            ->get();

        return DriverJobResource::collection($jobs);
    }

    public function history(Request $request): AnonymousResourceCollection
    {
        $driver = $this->driver($request);

        return DriverJobResource::collection(
            Booking::query()->where('driver_id', $driver->id)->where('status', BookingStatus::Completed)
                ->with(['customer', 'vehicleType', 'pickupLocation'])->latest('completed_at')->paginate(20)
        );
    }

    public function accept(Request $request, Booking $booking, TransitionBooking $transition): JsonResponse
    {
        return $this->move($request, $booking, BookingStatus::Accepted, $transition, 'Accepted in the driver app');
    }

    public function decline(Request $request, Booking $booking, TransitionBooking $transition): JsonResponse
    {
        $reason = (string) ($request->validate(['reason' => ['nullable', 'string', 'max:300']])['reason'] ?? '');

        return $this->move($request, $booking, BookingStatus::Confirmed, $transition, 'Declined by driver'.($reason !== '' ? ": {$reason}" : ''));
    }

    public function status(DriverStatusRequest $request, Booking $booking, TransitionBooking $transition): JsonResponse
    {
        return $this->move($request, $booking, BookingStatus::from((string) $request->validated('status')), $transition, $request->validated('note'));
    }

    private function move(Request $request, Booking $booking, BookingStatus $to, TransitionBooking $transition, ?string $note): JsonResponse
    {
        $driver = $this->driver($request);
        abort_unless($booking->driver_id === $driver->id, 404);

        if (! $booking->status->driverMayMoveTo($to)) {
            return response()->json(['message' => "This job is {$booking->status->getLabel()} and can't be moved to {$to->getLabel()}."], 409);
        }

        try {
            $updated = $transition->handle($booking, $to, $driver, $note);
        } catch (BookingRuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        app(DriverPresence::class)->refresh($driver);

        if ($to === BookingStatus::Confirmed) {
            return response()->json(['message' => 'Job declined. The office has been told.']);
        }

        return response()->json(['job' => DriverJobResource::make($updated->load(['customer', 'vehicleType', 'pickupLocation']))->resolve($request)]);
    }

    private function driver(Request $request): Driver
    {
        $driver = $request->user()?->driver;
        abort_if($driver === null || $driver->status !== DriverStatus::Active, 403, 'Your driver account is not active.');

        return $driver;
    }
}
