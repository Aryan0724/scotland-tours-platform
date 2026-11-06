<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * What a line in a driver's ledger is. Stored in the wallet transaction's meta "kind".
 * Credits increase what we owe the driver; debits reduce it.
 */
enum LedgerEntryKind: string implements HasColor, HasLabel
{
    case Earning = 'earning';            // credit, needs approval
    case CashCollected = 'cash_collected'; // debit: the customer paid the driver
    case Payout = 'payout';              // debit: we paid the driver
    case DriverPayment = 'driver_payment'; // credit: the driver paid us cash they held
    case Adjustment = 'adjustment';      // either way, with a note

    public function getLabel(): string
    {
        return match ($this) {
            self::Earning => 'Trip earning',
            self::CashCollected => 'Fare collected by driver',
            self::Payout => 'Payout to driver',
            self::DriverPayment => 'Payment from driver',
            self::Adjustment => 'Adjustment',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Earning => 'success',
            self::CashCollected => 'warning',
            self::Payout => 'info',
            self::DriverPayment => 'info',
            self::Adjustment => 'gray',
        };
    }
}
