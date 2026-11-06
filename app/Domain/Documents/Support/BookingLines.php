<?php

declare(strict_types=1);

namespace App\Domain\Documents\Support;

use App\Domain\Booking\Models\Booking;

/**
 * The fare lines printed on a booking's receipt or confirmation, taken from the price the
 * customer was quoted. VAT is shown in the totals, not as a line. If staff changed the fare
 * after booking, the quoted lines no longer add up, so a single "Agreed fare" line is used.
 */
final class BookingLines
{
    /** @return list<array{label: string, amount_pence: int}> */
    public static function for(Booking $booking): array
    {
        $booking->loadMissing('returnLeg');
        $snapshot = $booking->quote_snapshot ?? [];
        $taxIncluded = (bool) ($snapshot['tax_included'] ?? true);
        $expected = $taxIncluded ? $booking->total_pence : $booking->total_pence - $booking->tax_pence;

        $lines = [];
        foreach ($snapshot['lines'] ?? [] as $line) {
            if (($line['type'] ?? null) === 'tax' || (int) ($line['amount_pence'] ?? 0) === 0) {
                continue;
            }
            $lines[] = ['label' => (string) $line['label'], 'amount_pence' => (int) $line['amount_pence']];
        }

        if ($lines === [] || array_sum(array_column($lines, 'amount_pence')) !== $expected) {
            return [['label' => $booking->returnLeg !== null ? 'Agreed fare (outward and return)' : 'Agreed fare', 'amount_pence' => $expected]];
        }

        return $lines;
    }
}
