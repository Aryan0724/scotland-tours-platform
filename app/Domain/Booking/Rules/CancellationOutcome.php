<?php

declare(strict_types=1);

namespace App\Domain\Booking\Rules;

final readonly class CancellationOutcome
{
    public function __construct(
        public int $refundPence,
        public int $refundBps,
        public ?int $matchedHoursBefore,
        public float $hoursNotice,
    ) {
    }

    public function isFullRefund(): bool
    {
        return $this->refundBps === 10_000;
    }

    public function summary(): string
    {
        if ($this->matchedHoursBefore === null) {
            return 'Cancelled with less notice than the policy allows, so no refund is due.';
        }

        $pct = rtrim(rtrim(number_format($this->refundBps / 100, 2), '0'), '.');

        return "Cancelled at least {$this->matchedHoursBefore} hours before pick-up: {$pct}% refund.";
    }
}
