<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Actions\CancelBooking;
use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Actions\RequestBookingChange;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\CancelledBy;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Domain\Pricing\Engine\Money;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\ChangeBookingRequest;
use App\Http\Requests\Api\LookupBookingRequest;
use App\Http\Requests\Api\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Support\Api\ManageToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Online booking and "manage my booking" for the website and customer app.
 * Customers without an account look a booking up by reference and email, and get a
 * manage token (X-Manage-Token header) for the calls that follow.
 */
final class BookingController extends BaseApiController
{
    public function store(StoreBookingRequest $request, CreateBooking $create, PaymentGateway $gateway): JsonResponse
    {
        // Bearer token = the app; a signed-in session (or a guest) = the website.
        $source = $request->bearerToken() !== null ? BookingSource::App : BookingSource::Website;
        $user = $request->user();
        $customerId = $user !== null && $user->email_verified_at !== null ? $user->customer?->id : null;

        try {
            $booking = $create->handle($request->toBookingData($source, $customerId));
        } catch (BookingRuleViolation|UnquotableJourney $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $payment = null;
        if ($booking->payment_method === PaymentMethod::Card && $booking->total_pence > 0) {
            $result = $gateway->createPaymentIntent($booking, $booking->total_pence);
            if (! $result->successful) {
                // The booking stays pending and is released automatically if never paid.
                return response()->json([
                    'message' => 'We could not start the card payment. Please try again or call us.',
                    'booking' => ['reference' => $booking->reference],
                ], 502);
            }

            $booking->payments()->create([
                'kind' => PaymentKind::Charge,
                'provider' => 'stripe',
                'provider_reference' => $result->reference,
                'method' => 'card',
                'amount_pence' => $booking->total_pence,
                'status' => PaymentRecordStatus::Pending,
            ]);

            $payment = ['client_secret' => $result->clientSecret, 'amount_pence' => $booking->total_pence];
        }

        return response()->json([
            'booking' => BookingResource::make($booking->load(['vehicleType', 'returnLeg.vehicleType']))->resolve($request),
            'manage_token' => ManageToken::for($booking),
            'payment' => $payment,
        ], 201);
    }

    /** POST /bookings/lookup: reference + email → booking and manage token. Throttled. */
    public function lookup(LookupBookingRequest $request): JsonResponse
    {
        $booking = Booking::query()
            ->where('reference', strtoupper(trim((string) $request->validated('reference'))))
            ->whereHas('customer', fn ($q) => $q->where('email', strtolower(trim((string) $request->validated('email')))))
            ->first();

        if ($booking === null) {
            // Same answer whether the reference or the email is wrong.
            return response()->json(['message' => 'We could not find a booking with those details.'], 404);
        }

        return response()->json([
            'booking' => BookingResource::make($booking->load(['vehicleType', 'driver', 'vehicle', 'returnLeg.vehicleType', 'returnLeg.driver', 'returnLeg.vehicle']))->resolve($request),
            'manage_token' => ManageToken::for($booking),
        ]);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $booking = $this->authorised($request, $reference);

        return response()->json(['booking' => BookingResource::make($booking->load(['vehicleType', 'driver', 'vehicle', 'returnLeg.vehicleType', 'returnLeg.driver', 'returnLeg.vehicle']))->resolve($request)]);
    }

    /** What the customer would get back if they cancelled now. */
    public function cancellationPreview(Request $request, string $reference, CancelBooking $cancel): JsonResponse
    {
        $booking = $this->authorised($request, $reference);
        $outcome = $cancel->preview($booking);

        return response()->json([
            'can_cancel' => $booking->status->canTransitionTo(BookingStatus::Cancelled),
            'refund' => ['pence' => $outcome->refundPence, 'formatted' => Money::pence($outcome->refundPence)->format()],
            'summary' => $outcome->summary(),
        ]);
    }

    public function cancel(Request $request, string $reference, CancelBooking $cancel): JsonResponse
    {
        $booking = $this->authorised($request, $reference);
        $reason = (string) ($request->validate(['reason' => ['nullable', 'string', 'max:500']])['reason'] ?? '');

        try {
            $outcome = $cancel->handle($booking, CancelledBy::Customer, $reason !== '' ? $reason : 'Cancelled online by the customer', $booking->customer);
        } catch (BookingRuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'booking' => BookingResource::make($booking->refresh()->load('vehicleType'))->resolve($request),
            'refund' => ['pence' => $outcome->refundPence, 'formatted' => Money::pence($outcome->refundPence)->format()],
            'summary' => $outcome->summary(),
        ]);
    }

    /** Ask for a change; it is priced now and approved by staff. */
    public function requestChange(ChangeBookingRequest $request, string $reference, RequestBookingChange $changes): JsonResponse
    {
        $booking = $this->authorised($request, $reference);

        try {
            $change = $changes->handle($booking, $request->validated(), 'customer');
        } catch (BookingRuleViolation|UnquotableJourney $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Thanks. We will confirm the change by email shortly.',
            'new_total' => $change->new_total_pence !== null ? ['pence' => $change->new_total_pence, 'formatted' => Money::pence($change->new_total_pence)->format()] : null,
        ], 202);
    }

    /** A signed-in customer may open their own bookings; anyone else needs the manage token. */
    private function authorised(Request $request, string $reference): Booking
    {
        $booking = Booking::query()->where('reference', strtoupper($reference))->with('customer')->firstOrFail();

        $user = $request->user();
        $ownsIt = $user !== null && $booking->customer->user_id !== null && $booking->customer->user_id === $user->id;

        abort_unless($ownsIt || ManageToken::valid($booking, $request->header('X-Manage-Token')), 404);

        return $booking;
    }
}
