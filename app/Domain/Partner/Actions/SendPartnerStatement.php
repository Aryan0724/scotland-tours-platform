<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions;

use App\Domain\Partner\Enums\StatementStatus;
use App\Domain\Partner\Models\PartnerStatement;
use App\Domain\Partner\Notifications\PartnerStatementReady;
use DomainException;

/** Sends an approved statement to the partner and marks it as sent. */
final readonly class SendPartnerStatement
{
    public function handle(PartnerStatement $statement): PartnerStatement
    {
        if ($statement->status === StatementStatus::Draft) {
            throw new DomainException('Approve the statement before sending it.');
        }
        if (blank($statement->partner->email)) {
            throw new DomainException('This partner has no email address.');
        }

        $statement->partner->notify(new PartnerStatementReady($statement));

        $statement->forceFill([
            'sent_at' => now(),
            'status' => $statement->status === StatementStatus::Paid ? StatementStatus::Paid : StatementStatus::Sent,
        ])->save();

        return $statement;
    }
}
