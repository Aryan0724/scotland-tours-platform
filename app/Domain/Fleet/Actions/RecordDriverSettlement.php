<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Actions;

use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Enums\SettlementMethod;
use App\Domain\Fleet\Models\Driver;
use App\Models\User;
use Bavix\Wallet\Models\Transaction;
use DomainException;

/**
 * Records money actually moving between the company and a driver, with how it was settled
 * and the bank or receipt reference:
 *  - a payout to the driver reduces what we owe them;
 *  - a payment from the driver (fares they collected) reduces what they owe us;
 *  - an adjustment corrects the balance either way, with a reason.
 */
final readonly class RecordDriverSettlement
{
    public function handle(
        Driver $driver,
        LedgerEntryKind $kind,
        int $amountPence,
        ?SettlementMethod $method,
        string $reference,
        ?string $note,
        User $actor,
        bool $credit = false,
    ): Transaction {
        if ($amountPence <= 0) {
            throw new DomainException('Enter an amount above zero.');
        }
        if (trim($reference) === '') {
            throw new DomainException('A reference is required.');
        }

        $meta = array_filter([
            'kind' => $kind->value,
            'method' => $method?->value,
            'reference' => trim($reference),
            'description' => match ($kind) {
                LedgerEntryKind::Payout => 'Payout'.($method ? ' by '.strtolower($method->getLabel()) : '').', ref '.trim($reference),
                LedgerEntryKind::DriverPayment => 'Received from driver'.($method ? ' by '.strtolower($method->getLabel()) : '').', ref '.trim($reference),
                default => 'Adjustment, ref '.trim($reference),
            },
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            'recorded_by' => $actor->id,
            'recorded_by_name' => $actor->name,
        ], static fn ($v): bool => $v !== null);

        $transaction = match ($kind) {
            LedgerEntryKind::Payout => $driver->forceWithdraw($amountPence, $meta),
            LedgerEntryKind::DriverPayment => $driver->deposit($amountPence, $meta),
            LedgerEntryKind::Adjustment => $credit ? $driver->deposit($amountPence, $meta) : $driver->forceWithdraw($amountPence, $meta),
            default => throw new DomainException('Use the trip completion to record earnings.'),
        };

        activity('driver_pay')->performedOn($driver)->causedBy($actor)
            ->withProperties(['transaction' => $transaction->uuid, 'amount_pence' => $transaction->amountInt, 'reference' => $meta['reference']])
            ->log($kind->getLabel().' recorded');

        return $transaction;
    }
}
