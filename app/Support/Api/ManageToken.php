<?php

declare(strict_types=1);

namespace App\Support\Api;

use App\Domain\Booking\Models\Booking;

/**
 * Lets a customer manage a booking without an account. Looking a booking up by reference
 * and email returns this token; later calls must send it. It is an HMAC of the reference
 * and the customer's email, so it stops working if either changes and needs no storage.
 */
final class ManageToken
{
    public static function for(Booking $booking): string
    {
        $booking->loadMissing('customer');

        return hash_hmac('sha256', $booking->reference.'|'.strtolower((string) $booking->customer->email), (string) config('app.key'));
    }

    public static function valid(Booking $booking, ?string $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals(self::for($booking), $token);
    }
}
