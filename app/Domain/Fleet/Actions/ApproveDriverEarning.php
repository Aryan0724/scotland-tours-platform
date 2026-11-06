<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Actions;

use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Support\DriverLedger;
use App\Models\User;
use Bavix\Wallet\Models\Transaction;
use DomainException;

/** A manager approves a trip earning: it moves from "in process" into the driver's balance. */
final readonly class ApproveDriverEarning
{
    public function handle(Driver $driver, Transaction $entry, User $approver): Transaction
    {
        if ((int) $entry->payable_id !== (int) $driver->id || DriverLedger::kind($entry) !== LedgerEntryKind::Earning) {
            throw new DomainException('That is not a trip earning for this driver.');
        }
        if ($entry->confirmed) {
            return $entry;
        }

        $entry->meta = [...($entry->meta ?? []), 'approved_by' => $approver->id, 'approved_by_name' => $approver->name, 'approved_at' => now()->toIso8601String()];
        $entry->save();
        $driver->confirm($entry);

        activity('driver_pay')->performedOn($driver)->causedBy($approver)
            ->withProperties(['transaction' => $entry->uuid, 'amount_pence' => $entry->amountInt])
            ->log('Approved trip earning '.($entry->meta['reference'] ?? ''));

        return $entry->refresh();
    }
}
