<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Models\Lead;
use App\Domain\Fleet\Models\Document;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Pages\Dispatch;
use App\Filament\Resources\Leads\LeadResource;
use App\Support\Auth\Permission;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/** Top-of-dashboard numbers. Revenue figures need "see revenue". */
class OperationsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::DashboardView);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $today = Carbon::today();

        $stats = [
            Stat::make('Trips today', (string) Booking::query()->revenue()->onDay($today)->count())
                ->description(Booking::query()->revenue()->onDay(Carbon::tomorrow())->count().' tomorrow'),
            Stat::make('Need a driver', (string) $unassigned = Booking::query()->needsDriver()->whereBetween('pickup_at', [now(), now()->addDays(2)])->count())
                ->description('In the next 48 hours')
                ->color($unassigned > 0 ? 'danger' : 'success')
                ->url($user?->can(Permission::BookingsAssignDriver) ? Dispatch::getUrl() : null),
            Stat::make('Documents expiring', (string) (Document::query()->expiringWithin(30)->count() + Document::query()->expired()->count()))
                ->description(Document::query()->expired()->count().' already expired')
                ->color(Document::query()->expired()->exists() ? 'danger' : 'warning'),
        ];

        if ($user?->can(Permission::CrmView)) {
            $leads = Lead::query()->visibleTo($user);
            $stats[] = Stat::make('Open leads', (string) (clone $leads)->open()->count())
                ->description((clone $leads)->overdueFollowUp()->count().' follow-ups overdue')
                ->url(LeadResource::getUrl('index'));
        }

        if ($user?->can(Permission::DashboardRevenue)) {
            $month = (int) Booking::query()->revenue()->where('pickup_at', '>=', now()->startOfMonth())->where('pickup_at', '<', now()->startOfMonth()->addMonth())->sum('total_pence');
            $last = (int) Booking::query()->revenue()->whereBetween('pickup_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->sum('total_pence');
            $trend = Booking::query()->revenue()->where('pickup_at', '>=', now()->subDays(14)->startOfDay())->where('pickup_at', '<', now()->endOfDay())
                ->selectRaw('DATE(pickup_at) as d, SUM(total_pence) as t')->groupBy('d')->orderBy('d')->pluck('t')->map(fn ($v): int => (int) $v)->all();

            $stats[] = Stat::make('Booked this month', Money::pence($month)->format())
                ->description('Last month '.Money::pence($last)->format())
                ->chart($trend);
        }

        return $stats;
    }
}
