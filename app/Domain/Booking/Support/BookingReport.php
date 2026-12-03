<?php

declare(strict_types=1);

namespace App\Domain\Booking\Support;

use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Enums\LeadStage;
use App\Domain\Crm\Models\Lead;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the Reports page (admin guide section 11). Amounts are in pence. Kept out of
 * the Filament layer so the same numbers can feed exports or a future API. The SQL is
 * portable across MySQL, PostgreSQL and SQLite.
 */
final readonly class BookingReport
{
    public function __construct(private CarbonImmutable $from, private CarbonImmutable $to) {}

    /** @return array{bookings: int, value: int, refunds: int, net: int, average: int, cancelled: int} */
    public function summary(): array
    {
        $count = $this->revenueQuery()->count();
        $value = (int) $this->revenueQuery()->sum('total_pence');
        $refunds = (int) $this->revenueQuery()->sum('refunded_pence');
        $inPeriod = fn (): Builder => Booking::query()->whereNull('return_of_id')->whereBetween('pickup_at', [$this->from, $this->to]);

        return [
            'bookings' => $count,
            'value' => $value,
            'refunds' => $refunds,
            'net' => $value - $refunds,
            'average' => $count > 0 ? intdiv($value, $count) : 0,
            'cancelled' => $inPeriod()->where('status', BookingStatus::Cancelled)->count(),
        ];
    }

    /** @return list<array{label: string, bookings: int, value: int}> */
    public function bySource(): array
    {
        return $this->revenueQuery()
            ->groupBy('source')
            ->orderByDesc(DB::raw('SUM(total_pence)'))
            ->get(['source', DB::raw('COUNT(*) as bookings'), DB::raw('SUM(total_pence) as value')])
            ->map(function ($r): array {
                $source = $r->source instanceof BackedEnum ? $r->source : BookingSource::tryFrom((string) $r->source);

                return ['label' => $source?->getLabel() ?? (string) $r->source, 'bookings' => (int) $r->bookings, 'value' => (int) $r->value];
            })
            ->values()
            ->all();
    }

    /** @return list<array{label: string, bookings: int, value: int}> */
    public function byVehicleType(): array
    {
        return $this->joinedRows('vehicle_types', 'vehicle_type_id', ['vehicle_types.name'], fn ($r): string => (string) $r->name);
    }

    /** @return list<array{label: string, bookings: int, value: int}> */
    public function byPartner(): array
    {
        return $this->joinedRows('partners', 'partner_id', ['partners.company_name'], fn ($r): string => (string) $r->company_name);
    }

    /** Completed trips per driver. @return list<array{label: string, bookings: int, value: int}> */
    public function byDriver(): array
    {
        return Booking::query()
            ->whereNull('return_of_id')
            ->where('bookings.status', BookingStatus::Completed)
            ->whereBetween('bookings.pickup_at', [$this->from, $this->to])
            ->join('drivers', 'drivers.id', '=', 'bookings.driver_id')
            ->groupBy('drivers.id', 'drivers.first_name', 'drivers.last_name')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->get(['drivers.first_name', 'drivers.last_name', DB::raw('COUNT(*) as bookings'), DB::raw('SUM(bookings.total_pence) as value')])
            ->map(fn ($r): array => ['label' => trim("{$r->first_name} {$r->last_name}"), 'bookings' => (int) $r->bookings, 'value' => (int) $r->value])
            ->values()
            ->all();
    }

    /**
     * Conversion for leads created in the period, optionally for one salesperson.
     *
     * @return array{leads: int, converted: int, lost: int, rate_bps: int}
     */
    public function leads(?User $owner = null): array
    {
        $q = fn (): Builder => Lead::query()
            ->whereBetween('created_at', [$this->from, $this->to])
            ->when($owner, fn (Builder $q) => $q->where('assigned_to', $owner?->id));

        $total = $q()->count();
        $converted = $q()->where('stage', LeadStage::Converted)->count();

        return [
            'leads' => $total,
            'converted' => $converted,
            'lost' => $q()->where('stage', LeadStage::Lost)->count(),
            'rate_bps' => $total > 0 ? intdiv($converted * 10_000, $total) : 0,
        ];
    }

    /** @return Builder<Booking> */
    private function revenueQuery(): Builder
    {
        return Booking::query()->revenue()->whereBetween('bookings.pickup_at', [$this->from, $this->to]);
    }

    /**
     * @param  list<string>  $groupColumns
     * @return list<array{label: string, bookings: int, value: int}>
     */
    private function joinedRows(string $table, string $foreignKey, array $groupColumns, callable $label): array
    {
        return $this->revenueQuery()
            ->join($table, "{$table}.id", '=', "bookings.{$foreignKey}")
            ->groupBy("{$table}.id", ...$groupColumns)
            ->orderByDesc(DB::raw('SUM(bookings.total_pence)'))
            ->get([...$groupColumns, DB::raw('COUNT(*) as bookings'), DB::raw('SUM(bookings.total_pence) as value')])
            ->map(fn ($r): array => ['label' => $label($r), 'bookings' => (int) $r->bookings, 'value' => (int) $r->value])
            ->values()
            ->all();
    }
}
