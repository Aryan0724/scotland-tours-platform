<?php

declare(strict_types=1);

namespace App\Domain\Partner\Rules;

/**
 * Works out a partner's commission on a completed booking (admin guide section 9).
 *
 * The most specific rule wins: route and service, then route, then service, then the
 * partner's general rule. A rule is a percentage of the booking value or a fixed amount.
 */
final readonly class CommissionCalculator
{
    /**
     * @param  list<array{route_id: ?int, service_type: ?string, kind: string, value: int}>  $rules
     */
    public function calculate(array $rules, int $bookingValuePence, ?int $routeId, string $serviceType): ?CommissionResult
    {
        $best = null;
        $bestScore = -1;

        foreach ($rules as $rule) {
            if ($rule['route_id'] !== null && $rule['route_id'] !== $routeId) {
                continue;
            }

            if ($rule['service_type'] !== null && $rule['service_type'] !== $serviceType) {
                continue;
            }

            $score = ($rule['route_id'] !== null ? 2 : 0) + ($rule['service_type'] !== null ? 1 : 0);
            if ($score > $bestScore) {
                $best = $rule;
                $bestScore = $score;
            }
        }

        if ($best === null) {
            return null;
        }

        $amount = $best['kind'] === 'percent'
            ? intdiv($bookingValuePence * $best['value'] + 5_000, 10_000)
            : min($best['value'], $bookingValuePence);

        return new CommissionResult($amount, $best['kind'], $best['value']);
    }
}
