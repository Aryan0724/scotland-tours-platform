<?php

declare(strict_types=1);

namespace App\Domain\Booking\Rules;

/**
 * Booking references customers read out over the phone: ST-26-K7M4Q.
 * Uses an alphabet without look-alike characters (no 0/O, 1/I/L).
 */
final class BookingReference
{
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function generate(string $prefix = 'ST', ?\DateTimeImmutable $now = null, int $length = 5): string
    {
        $year = ($now ?? new \DateTimeImmutable())->format('y');
        $code = '';
        $max = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return "{$prefix}-{$year}-{$code}";
    }

    public static function isValid(string $reference, string $prefix = 'ST'): bool
    {
        return (bool) preg_match('/^'.preg_quote($prefix, '/').'-\d{2}-['.self::ALPHABET.']{5}$/', strtoupper($reference));
    }
}
