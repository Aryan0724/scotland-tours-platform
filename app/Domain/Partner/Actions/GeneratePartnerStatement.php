<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Partner\Enums\CommissionStatus;
use App\Domain\Partner\Enums\PaymentTerms;
use App\Domain\Partner\Enums\StatementStatus;
use App\Domain\Partner\Models\Partner;
use App\Domain\Partner\Models\PartnerCommission;
use App\Domain\Partner\Models\PartnerStatement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Builds a partner's monthly statement: every completed booking in the month, its value
 * and the commission earned. For partners on monthly invoicing, the statement also
 * carries the invoice total for all their completed trips (admin guide section 9).
 *
 * Re-running for the same month refreshes a draft; approved statements are never changed.
 */
final readonly class GeneratePartnerStatement
{
    public function handle(Partner $partner, CarbonImmutable $month): PartnerStatement
    {
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        return DB::transaction(function () use ($partner, $start, $end): PartnerStatement {
            $statement = PartnerStatement::query()->firstOrNew([
                'partner_id' => $partner->id,
                'period_start' => $start->toDateString(),
            ]);

            if ($statement->exists && $statement->status !== StatementStatus::Draft) {
                return $statement;
            }

            $bookings = Booking::query()
                ->where('partner_id', $partner->id)
                ->whereNull('return_of_id')
                ->whereIn('status', [BookingStatus::Completed, BookingStatus::Refunded])
                ->whereBetween('completed_at', [$start, $end])
                ->get(['id', 'total_pence', 'refunded_pence', 'paid_pence']);

            $value = (int) $bookings->sum(fn (Booking $b): int => max(0, $b->total_pence - $b->refunded_pence));
            // Only what is still owed goes on the partner's invoice: trips the guest paid by card or
            // in cash to the driver are already settled and must not be billed to the partner again.
            $owed = (int) $bookings->sum(fn (Booking $b): int => max(0, $b->total_pence - $b->refunded_pence - max(0, $b->paid_pence - $b->refunded_pence)));

            $statement->fill([
                'number' => $statement->number ?? sprintf('PS-%s-%04d', $start->format('Ym'), $partner->id),
                'period_end' => $end->toDateString(),
                'bookings_count' => $bookings->count(),
                'bookings_value_pence' => $value,
                'status' => StatementStatus::Draft,
            ]);
            $statement->save();

            // Attach this month's unstatemented commission.
            PartnerCommission::query()
                ->where('partner_id', $partner->id)
                ->whereIn('booking_id', $bookings->pluck('id'))
                ->where(fn ($q) => $q->whereNull('partner_statement_id')->orWhere('partner_statement_id', $statement->id))
                ->update(['partner_statement_id' => $statement->id]);

            $commission = (int) PartnerCommission::query()
                ->where('partner_statement_id', $statement->id)
                ->where('status', '!=', CommissionStatus::Void)
                ->sum('amount_pence');

            $statement->forceFill([
                'commission_pence' => $commission,
                'invoice_total_pence' => $partner->payment_terms === PaymentTerms::MonthlyInvoice ? $owed : 0,
            ])->save();

            return $statement;
        });
    }

    public function approve(PartnerStatement $statement, int $approverId): PartnerStatement
    {
        DB::transaction(function () use ($statement, $approverId): void {
            $statement->forceFill(['status' => StatementStatus::Approved, 'approved_by' => $approverId, 'approved_at' => now()])->save();
            $statement->commissions()->where('status', CommissionStatus::Pending)->update(['status' => CommissionStatus::Approved]);
        });

        return $statement;
    }

    public function markPaid(PartnerStatement $statement): PartnerStatement
    {
        DB::transaction(function () use ($statement): void {
            $statement->forceFill(['status' => StatementStatus::Paid, 'paid_at' => now()])->save();
            $statement->commissions()->whereIn('status', [CommissionStatus::Pending, CommissionStatus::Approved])->update(['status' => CommissionStatus::Paid]);
        });

        return $statement;
    }
}
