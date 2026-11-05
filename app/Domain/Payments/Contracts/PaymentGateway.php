<?php

declare(strict_types=1);

namespace App\Domain\Payments\Contracts;

use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Data\GatewayResult;

/**
 * The payment provider boundary. Card details never touch our servers: the website and
 * apps collect them with the provider's own fields, and we only see references.
 */
interface PaymentGateway
{
    /** Start an online card payment; returns the client secret the website/app needs. */
    public function createPaymentIntent(Booking $booking, int $amountPence): GatewayResult;

    /** A hosted payment page link for phone and email bookings. */
    public function createPaymentLink(Booking $booking, int $amountPence, int $validHours): GatewayResult;

    public function refund(Booking $booking, string $chargeReference, int $amountPence, string $reason): GatewayResult;

    /**
     * Verify and parse a webhook from the provider.
     *
     * @return array{type: string, reference: string, booking_reference: ?string, amount_pence: int, method: ?string}|null
     */
    public function parseWebhook(string $payload, string $signature): ?array;
}
