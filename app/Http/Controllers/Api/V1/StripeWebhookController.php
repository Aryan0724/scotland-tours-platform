<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Actions\RecordPayment;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Stripe calls this when a payment succeeds or fails. The signature is checked by the
 * gateway; unsigned or unknown requests get a 400. Recording is idempotent, so Stripe's
 * retries are safe. Card bookings are confirmed here, never by the browser.
 */
final class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, RecordPayment $record): JsonResponse
    {
        $event = $gateway->parseWebhook($request->getContent(), (string) $request->header('Stripe-Signature'));
        if ($event === null) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $booking = $event['booking_reference'] ? Booking::query()->where('reference', $event['booking_reference'])->first() : null;

        match ($event['type']) {
            'payment_succeeded' => $booking !== null
                ? $record->handle($booking, (string) $event['reference'], (int) $event['amount_pence'], $event['method'])
                : Log::warning('Stripe payment for unknown booking', $event),
            'payment_failed' => Payment::query()->where('provider', 'stripe')->where('provider_reference', $event['reference'])
                ->where('status', PaymentRecordStatus::Pending)->update(['status' => PaymentRecordStatus::Failed]),
            'refund_confirmed' => Log::info('Stripe refund confirmed', $event),
            default => null,
        };

        return response()->json(['received' => true]);
    }
}
