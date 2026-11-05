<?php

declare(strict_types=1);

namespace App\Domain\Booking\Rules;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Time-based cancellation rules: how much is refunded depends on how long before
 * pickup the cancellation happens. Rules are set in Settings, for example
 * "24+ hours before: 100%", "2+ hours before: 50%", otherwise nothing.
 */
final readonly class CancellationPolicy
{
    /** @var list<array{hours_before: int, refund_bps: int}> sorted longest notice first */
    private array $rules;

    /**
     * @param  list<array{hours_before: int, refund_bps: int}>  $rules
     */
    public function __construct(array $rules)
    {
        foreach ($rules as $rule) {
            if ($rule['hours_before'] < 0 || $rule['refund_bps'] < 0 || $rule['refund_bps'] > 10_000) {
                throw new InvalidArgumentException('Cancellation rules need hours >= 0 and a refund between 0% and 100%.');
            }
        }

        usort($rules, static fn (array $a, array $b): int => $b['hours_before'] <=> $a['hours_before']);
        $this->rules = array_values($rules);
    }

    public static function freeUpTo24Hours(): self
    {
        return new self([['hours_before' => 24, 'refund_bps' => 10_000]]);
    }

    public function evaluate(int $paidPence, DateTimeImmutable $pickupAt, DateTimeImmutable $cancelledAt): CancellationOutcome
    {
        $hoursNotice = ($pickupAt->getTimestamp() - $cancelledAt->getTimestamp()) / 3600;

        foreach ($this->rules as $rule) {
            if ($hoursNotice >= $rule['hours_before']) {
                $refund = intdiv($paidPence * $rule['refund_bps'] + 5_000, 10_000);

                return new CancellationOutcome($refund, $rule['refund_bps'], $rule['hours_before'], $hoursNotice);
            }
        }

        return new CancellationOutcome(0, 0, null, $hoursNotice);
    }

    /** @return list<array{hours_before: int, refund_bps: int}> */
    public function rules(): array
    {
        return $this->rules;
    }
}
