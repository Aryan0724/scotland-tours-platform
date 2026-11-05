<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Partner\Enums\CommissionStatus;
use App\Domain\Partner\Models\PartnerCommission;
use App\Domain\Partner\Models\PartnerCommissionRule;
use App\Domain\Partner\Rules\CommissionCalculator;

/**
 * When a partner booking is completed, works out the partner's commission from their
 * agreement and adds it to their running balance (admin guide section 9). Idempotent.
 */
final readonly class RecordPartnerCommission
{
    public function __construct(private CommissionCalculator $calculator)
    {
    }

    public function handle(Booking $booking): ?PartnerCommission
    {
        if ($booking->partner_id === null || $booking->isReturnLeg()) {
            return null;
        }

        $rules = PartnerCommissionRule::query()
            ->where('partner_id', $booking->partner_id)
            ->get()
            ->map(fn (PartnerCommissionRule $r): array => [
                'route_id' => $r->route_id,
                'service_type' => $r->service_type,
                'kind' => $r->kind->value,
                'value' => $r->value,
            ])
            ->values()
            ->all();

        $value = max(0, $booking->total_pence - $booking->refunded_pence);
        $routeId = $booking->quote_snapshot['route_id'] ?? null;
        $result = $this->calculator->calculate($rules, $value, $routeId !== null ? (int) $routeId : null, $booking->service_type->value);

        if ($result === null || $result->amountPence === 0) {
            return null;
        }

        return PartnerCommission::query()->firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'partner_id' => $booking->partner_id,
                'booking_value_pence' => $value,
                'amount_pence' => $result->amountPence,
                'status' => CommissionStatus::Pending,
            ],
        );
    }
}
