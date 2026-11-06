<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Enums;

use Filament\Support\Contracts\HasLabel;

/** How money between the company and a driver was actually settled. */
enum SettlementMethod: string implements HasLabel
{
    case BankTransfer = 'bank_transfer';
    case Wire = 'wire';
    case Cash = 'cash';
    case Cheque = 'cheque';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::BankTransfer => 'Bank transfer',
            self::Wire => 'Wire transfer',
            self::Cash => 'Cash',
            self::Cheque => 'Cheque',
            self::Other => 'Other',
        };
    }
}
