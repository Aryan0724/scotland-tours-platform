<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Support;

use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Models\Driver;
use Bavix\Wallet\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;

/** Reads a driver's pay ledger (bavix/laravel-wallet transactions on the driver). */
final class DriverLedger
{
    /** @return Builder<Transaction> */
    public function entries(Driver $driver): Builder
    {
        return Transaction::query()
            ->where('payable_type', $driver->getMorphClass())
            ->where('payable_id', $driver->getKey());
    }

    public function entryFor(Driver $driver, LedgerEntryKind $kind, Booking $booking): ?Transaction
    {
        return $this->entries($driver)
            ->where('meta->kind', $kind->value)
            ->where('meta->booking_id', $booking->id)
            ->first();
    }

    /**
     * @return array{balance_pence: int, pending_pence: int, pending_count: int}
     *                                                                           balance: approved credits minus debits, what we owe the driver now (negative: they owe us);
     *                                                                           pending: trip earnings waiting for approval.
     */
    public function summary(Driver $driver): array
    {
        $driver->loadMissing('wallet');
        $pending = $this->entries($driver)->where('confirmed', false)->where('type', 'deposit');

        return [
            'balance_pence' => (int) $driver->balanceInt,
            'pending_pence' => (int) (clone $pending)->sum('amount'),
            'pending_count' => (clone $pending)->count(),
        ];
    }

    public static function kind(Transaction $transaction): ?LedgerEntryKind
    {
        return LedgerEntryKind::tryFrom((string) ($transaction->meta['kind'] ?? ''));
    }
}
