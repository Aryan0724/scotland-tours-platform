<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateways;

use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Data\GatewayResult;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Throwable;

/**
 * Stripe: Payment Intents for website/app checkout (cards, Apple Pay, Google Pay),
 * Checkout Sessions as payment links, and refunds. Amounts are in pence (GBP).
 */
final readonly class StripeGateway implements PaymentGateway
{
    public function __construct(
        private StripeClient $stripe,
        private LoggerInterface $logger,
        private string $webhookSecret,
        private string $successUrl,
    ) {
    }

    public function createPaymentIntent(Booking $booking, int $amountPence): GatewayResult
    {
        try {
            $intent = $this->stripe->paymentIntents->create([
                'amount' => $amountPence,
                'currency' => 'gbp',
                'automatic_payment_methods' => ['enabled' => true],
                'receipt_email' => $booking->customer->email,
                'description' => "Scotland Tours booking {$booking->reference}",
                'metadata' => ['booking_reference' => $booking->reference, 'booking_id' => (string) $booking->id],
            ], ['idempotency_key' => "intent-{$booking->reference}-{$amountPence}"]);

            return new GatewayResult(true, $intent->id, $intent->client_secret);
        } catch (ApiErrorException $exception) {
            return $this->fail('create payment intent', $exception, $booking);
        }
    }

    public function createPaymentLink(Booking $booking, int $amountPence, int $validHours): GatewayResult
    {
        try {
            $session = $this->stripe->checkout->sessions->create([
                'mode' => 'payment',
                'customer_email' => $booking->customer->email,
                'expires_at' => now()->addHours(min($validHours, 24))->getTimestamp(), // Stripe allows up to 24 hours
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'gbp',
                        'unit_amount' => $amountPence,
                        'product_data' => ['name' => "Booking {$booking->reference}", 'description' => $booking->journeyLabel()],
                    ],
                ]],
                'payment_intent_data' => ['metadata' => ['booking_reference' => $booking->reference, 'booking_id' => (string) $booking->id]],
                'metadata' => ['booking_reference' => $booking->reference],
                'success_url' => $this->successUrl.'?ref='.$booking->reference,
            ], ['idempotency_key' => "link-{$booking->reference}-{$amountPence}-".now()->format('YmdH')]);

            return new GatewayResult(true, $session->id, url: $session->url);
        } catch (ApiErrorException $exception) {
            return $this->fail('create payment link', $exception, $booking);
        }
    }

    public function refund(Booking $booking, string $chargeReference, int $amountPence, string $reason): GatewayResult
    {
        try {
            $refund = $this->stripe->refunds->create([
                'payment_intent' => $chargeReference,
                'amount' => $amountPence,
                'reason' => 'requested_by_customer',
                'metadata' => ['booking_reference' => $booking->reference, 'note' => mb_substr($reason, 0, 450)],
            ], ['idempotency_key' => "refund-{$booking->reference}-{$amountPence}-".$booking->refunded_pence]);

            return new GatewayResult($refund->status !== 'failed', $refund->id, meta: ['status' => $refund->status]);
        } catch (ApiErrorException $exception) {
            return $this->fail('refund', $exception, $booking);
        }
    }

    public function parseWebhook(string $payload, string $signature): ?array
    {
        try {
            $event = Webhook::constructEvent($payload, $signature, $this->webhookSecret);
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            return null;
        }

        $object = $event->data->object;

        return match ($event->type) {
            'payment_intent.succeeded' => [
                'type' => 'payment_succeeded',
                'reference' => (string) $object->id,
                'booking_reference' => $object->metadata['booking_reference'] ?? null,
                'amount_pence' => (int) $object->amount_received,
                'method' => $object->payment_method_types[0] ?? 'card',
            ],
            'payment_intent.payment_failed' => [
                'type' => 'payment_failed',
                'reference' => (string) $object->id,
                'booking_reference' => $object->metadata['booking_reference'] ?? null,
                'amount_pence' => (int) $object->amount,
                'method' => null,
            ],
            'charge.refunded' => [
                'type' => 'refund_confirmed',
                'reference' => (string) $object->payment_intent,
                'booking_reference' => $object->metadata['booking_reference'] ?? null,
                'amount_pence' => (int) $object->amount_refunded,
                'method' => null,
            ],
            default => ['type' => 'ignored', 'reference' => (string) ($object->id ?? ''), 'booking_reference' => null, 'amount_pence' => 0, 'method' => null],
        };
    }

    private function fail(string $what, Throwable $exception, Booking $booking): GatewayResult
    {
        $this->logger->error("Stripe {$what} failed", ['booking' => $booking->reference, 'error' => $exception->getMessage()]);

        return GatewayResult::failed('The payment provider did not accept the request. Please try again or use another method.');
    }
}
