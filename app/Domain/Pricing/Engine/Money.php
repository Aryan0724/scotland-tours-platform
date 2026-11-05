<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

use InvalidArgumentException;
use JsonSerializable;

/**
 * An amount of money in pence (GBP minor units).
 *
 * All pricing arithmetic is done in whole pence so that the website, apps and admin
 * panel always agree to the penny. Percentages are expressed in basis points
 * (1% = 100 bps) and rounded half-up.
 */
final readonly class Money implements JsonSerializable
{
    private function __construct(public int $pence)
    {
    }

    public static function pence(int $pence): self
    {
        return new self($pence);
    }

    public static function pounds(int|float|string $pounds): self
    {
        if (! is_numeric($pounds)) {
            throw new InvalidArgumentException("Not a monetary amount: {$pounds}");
        }

        return new self((int) round(((float) $pounds) * 100, 0, PHP_ROUND_HALF_UP));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function plus(self $other): self
    {
        return new self($this->pence + $other->pence);
    }

    public function minus(self $other): self
    {
        return new self($this->pence - $other->pence);
    }

    public function times(int|float $factor): self
    {
        return new self((int) round($this->pence * $factor, 0, PHP_ROUND_HALF_UP));
    }

    /** Percentage of this amount, with the percentage given in basis points. */
    public function percent(int $basisPoints): self
    {
        return new self(self::roundHalfUpDiv($this->pence * $basisPoints, 10_000));
    }

    public function negate(): self
    {
        return new self(-$this->pence);
    }

    public function max(self $other): self
    {
        return $this->pence >= $other->pence ? $this : $other;
    }

    public function min(self $other): self
    {
        return $this->pence <= $other->pence ? $this : $other;
    }

    public function isZero(): bool
    {
        return $this->pence === 0;
    }

    public function isNegative(): bool
    {
        return $this->pence < 0;
    }

    public function greaterThan(self $other): bool
    {
        return $this->pence > $other->pence;
    }

    public function lessThan(self $other): bool
    {
        return $this->pence < $other->pence;
    }

    public function format(): string
    {
        $sign = $this->pence < 0 ? '-' : '';

        return $sign.'£'.number_format(abs($this->pence) / 100, 2);
    }

    public function jsonSerialize(): int
    {
        return $this->pence;
    }

    /** Integer division rounded half away from zero. */
    private static function roundHalfUpDiv(int $numerator, int $denominator): int
    {
        $sign = ($numerator < 0) !== ($denominator < 0) ? -1 : 1;
        $n = abs($numerator);
        $d = abs($denominator);

        return $sign * intdiv($n + intdiv($d, 2), $d);
    }
}
