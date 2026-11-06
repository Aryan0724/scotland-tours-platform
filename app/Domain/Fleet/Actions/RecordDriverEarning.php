<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Enums\DriverPayModel;
use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Support\DriverLedger;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Pricing\Engine\Money;
use Bavix\Wallet\Models\Transaction;

/**
 * Runs when a trip is completed. Adds the driver's pay for the trip to their ledger as a
 * credit awaiting approval ("in process"), using the pay model set on the driver:
 *  - share of fare: a percentage of this trip's fare before VAT;
 *  - fixed per trip;
 *  - hourly: from setting off ("on the way") to drop-off, or the booked hours for hourly hire.
 * If the customer paid the driver, the fare they collected is debited at the same time.
 * Safe to run twice.
 */
final readonly class RecordDriverEarning
{
    public function __construct(private DriverLedger $ledger) {}

    public function handle(Booking $booking): ?Transaction
    {
        if ($booking->status !== BookingStatus::Completed || $booking->driver_id === null) {
            return null;
        }

        /** @var Driver|null $driver */
        $driver = Driver::query()->find($booking->driver_id);
        if ($driver === null) {
            return null;
        }

        $this->debitCollectedFare($driver, $booking);

        if ($this->ledger->entryFor($driver, LedgerEntryKind::Earning, $booking) !== null) {
            return null;
        }

        [$amount, $basis] = $this->calculate($driver, $booking);
        if ($amount <= 0) {
            return null;
        }

        return $driver->deposit($amount, [
            'kind' => LedgerEntryKind::Earning->value,
            'booking_id' => $booking->id,
            'reference' => $booking->reference,
            'description' => "Trip {$booking->reference}: {$basis}",
        ], confirmed: false);
    }

    /**
     * @return array{0: int, 1: string} pence and how it was worked out
     */
    public function calculate(Driver $driver, Booking $booking): array
    {
        $model = $driver->pay_model ?? DriverPayModel::Percentage;
        $rate = (int) $driver->pay_rate;

        return match ($model) {
            DriverPayModel::Percentage => (function () use ($booking, $rate): array {
                $net = $this->netFare($booking);

                return [
                    intdiv($net * $rate + 5_000, 10_000),
                    rtrim(rtrim(number_format($rate / 100, 2), '0'), '.').'% of '.Money::pence($net)->format().' fare before VAT',
                ];
            })(),
            DriverPayModel::PerTrip => [$rate, 'fixed '.Money::pence($rate)->format().' per trip'],
            DriverPayModel::Hourly => (function () use ($booking, $rate): array {
                $minutes = $this->minutesWorked($booking);

                return [
                    intdiv($minutes * $rate + 30, 60),
                    sprintf('%dh %02dm at %s an hour', intdiv($minutes, 60), $minutes % 60, Money::pence($rate)->format()),
                ];
            })(),
        };
    }

    /**
     * This trip's fare without VAT. A return trip is booked and paid as one, so each leg's
     * share comes from the quoted lines (outward lines vs return lines).
     */
    public function netFare(Booking $booking): int
    {
        $outward = $booking->isReturnLeg() ? Booking::query()->find($booking->return_of_id) : $booking;
        if ($outward === null) {
            return 0;
        }

        $net = max(0, $outward->total_pence - $outward->tax_pence - $outward->refunded_pence);
        $snapshot = $outward->quote_snapshot ?? [];
        $sum = static fn (array $lines): int => array_sum(array_map(static fn (array $l): int => ($l['type'] ?? '') === 'tax' ? 0 : (int) ($l['amount_pence'] ?? 0), $lines));
        $outwardPart = $sum($snapshot['outward_lines'] ?? []);
        $returnPart = $sum($snapshot['return_lines'] ?? []);

        if ($returnPart <= 0 || $outwardPart + $returnPart <= 0) {
            return $booking->isReturnLeg() ? 0 : $net;
        }

        $share = $booking->isReturnLeg() ? $returnPart : $outwardPart;

        return intdiv($net * $share + intdiv($outwardPart + $returnPart, 2), $outwardPart + $returnPart);
    }

    public function minutesWorked(Booking $booking): int
    {
        if ($booking->hours) {
            return $booking->hours * 60;
        }

        $started = $booking->statusChanges()->where('to_status', BookingStatus::OnTheWay)->min('created_at')
            ?? $booking->statusChanges()->where('to_status', BookingStatus::InProgress)->min('created_at');
        $ended = $booking->completed_at;

        if ($started !== null && $ended !== null) {
            $minutes = (int) round(abs($ended->getTimestamp() - strtotime((string) $started)) / 60);
            if ($minutes > 0) {
                return min($minutes, 24 * 60);
            }
        }

        return max(0, (int) $booking->estimated_minutes);
    }

    /** Pay-the-driver trips: the driver is holding the customer's money, so it comes off what we owe them. */
    private function debitCollectedFare(Driver $driver, Booking $booking): void
    {
        $collected = (int) Payment::query()
            ->where('booking_id', $booking->id)
            ->where('provider', 'driver')
            ->where('status', PaymentRecordStatus::Succeeded)
            ->sum('amount_pence');

        if ($collected <= 0 || $this->ledger->entryFor($driver, LedgerEntryKind::CashCollected, $booking) !== null) {
            return;
        }

        $driver->forceWithdraw($collected, [
            'kind' => LedgerEntryKind::CashCollected->value,
            'booking_id' => $booking->id,
            'reference' => $booking->reference,
            'description' => "Fare collected from the customer on {$booking->reference}",
        ]);
    }
}
