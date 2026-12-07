<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingChangeRequest;
use App\Domain\Crm\Models\Lead;
use App\Domain\Fleet\Models\Document;
use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Pages\Dispatch;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Tickets\TicketResource;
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

        // 7-day sparkline for trips
        $tripsTrend = Booking::query()->revenue()
            ->where('pickup_at', '>=', now()->subDays(6)->startOfDay())
            ->where('pickup_at', '<=', now()->endOfDay())
            ->selectRaw('DATE(pickup_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->orderBy('d')
            ->pluck('c')
            ->map(fn ($v): float => (float) $v)
            ->all();

        $stats = [
            Stat::make('Trips today', (string) Booking::query()->revenue()->onDay($today)->count())
                ->description(Booking::query()->revenue()->onDay(Carbon::tomorrow())->count().' scheduled tomorrow')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->icon('heroicon-o-calendar-days')
                ->color('primary')
                ->chart($tripsTrend !== [] ? $tripsTrend : null),

            Stat::make('Need a driver', (string) $unassigned = Booking::query()->needsDriver()->whereBetween('pickup_at', [now(), now()->addDays(2)])->count())
                ->description($unassigned > 0 ? 'Action needed in next 48h' : 'All staged journeys covered')
                ->descriptionIcon($unassigned > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-badge')
                ->icon('heroicon-o-user-minus')
                ->color($unassigned > 0 ? 'danger' : 'success')
                ->url($user?->can(Permission::BookingsAssignDriver) ? Dispatch::getUrl() : null),

            Stat::make('Documents expiring', (string) (($expiring = Document::query()->expiringWithin(30)->count()) + ($expired = Document::query()->expired()->count())))
                ->description($expired > 0 ? "{$expired} already expired" : ($expiring > 0 ? "{$expiring} due within 30 days" : 'All fleet documents valid'))
                ->descriptionIcon($expired > 0 ? 'heroicon-m-x-circle' : ($expiring > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-shield-check'))
                ->icon('heroicon-o-document-check')
                ->color($expired > 0 ? 'danger' : ($expiring > 0 ? 'warning' : 'success')),
        ];

        if ($user?->can(Permission::DashboardRevenue)) {
            $month = (int) Booking::query()->revenue()->where('pickup_at', '>=', now()->startOfMonth())->where('pickup_at', '<', now()->startOfMonth()->addMonth())->sum('total_pence');
            $last = (int) Booking::query()->revenue()->whereBetween('pickup_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->sum('total_pence');
            $pctChange = $last > 0 ? round((($month - $last) / $last) * 100, 1) : ($month > 0 ? 100 : 0);

            $trend = Booking::query()->revenue()->where('pickup_at', '>=', now()->subDays(14)->startOfDay())->where('pickup_at', '<', now()->endOfDay())
                ->selectRaw('DATE(pickup_at) as d, SUM(total_pence) as t')->groupBy('d')->orderBy('d')->pluck('t')->map(fn ($v): float => (float) $v)->all();

            $stats[] = Stat::make('Booked this month', Money::pence($month)->format())
                ->description(($pctChange >= 0 ? "+{$pctChange}%" : "{$pctChange}%").' vs last month ('.Money::pence($last)->format().')')
                ->descriptionIcon($pctChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->icon('heroicon-o-currency-pound')
                ->color($pctChange >= 0 ? 'success' : 'warning')
                ->chart($trend !== [] ? $trend : null);
        }

        if ($user?->can(Permission::ReportsFinancial)) {
            $failed = Payment::query()->where('status', PaymentRecordStatus::Failed)->where('created_at', '>=', now()->subDays(7))->count();
            $stats[] = Stat::make('Failed payments', (string) $failed)
                ->description($failed > 0 ? "{$failed} in the last 7 days" : 'In the last 7 days')
                ->descriptionIcon($failed > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check')
                ->icon('heroicon-o-credit-card')
                ->color($failed > 0 ? 'danger' : 'success')
                ->url($failed > 0 ? PaymentResource::getUrl('index') : null);
        }

        if ($user?->can(Permission::BookingsApproveChanges) || $user?->can(Permission::BookingsUpdate)) {
            $pendingChanges = BookingChangeRequest::query()->where('status', ChangeRequestStatus::Pending)->count();
            $stats[] = Stat::make('Change requests', (string) $pendingChanges)
                ->description($pendingChanges > 0 ? 'Customer amendments waiting' : 'No pending changes')
                ->descriptionIcon($pendingChanges > 0 ? 'heroicon-m-pencil-square' : 'heroicon-m-check-badge')
                ->icon('heroicon-o-arrow-path')
                ->color($pendingChanges > 0 ? 'warning' : 'success')
                ->url(BookingResource::getUrl('index', ['tab' => 'change_requests']));
        }

        if ($user?->can(Permission::HelpdeskView)) {
            $awaiting = Ticket::query()->needsReply()->count();
            $overdue = Ticket::query()->needsReply()->where('created_at', '<=', now()->subDay())->count();
            $stats[] = Stat::make('Tickets to answer', (string) $awaiting)
                ->description($overdue > 0 ? "{$overdue} waiting over 24h" : ($awaiting > 0 ? 'Awaiting dispatch reply' : 'All inquiries answered'))
                ->descriptionIcon($overdue > 0 ? 'heroicon-m-clock' : 'heroicon-m-chat-bubble-left')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color($overdue > 0 ? 'danger' : ($awaiting > 0 ? 'warning' : 'success'))
                ->url(TicketResource::getUrl('index'));
        }

        if ($user?->can(Permission::CrmView)) {
            $leads = Lead::query()->visibleTo($user);
            $openCount = (clone $leads)->open()->count();
            $overdueCount = (clone $leads)->overdueFollowUp()->count();
            $stats[] = Stat::make('Open leads', (string) $openCount)
                ->description($overdueCount > 0 ? "{$overdueCount} follow-ups overdue" : 'Pipeline fully up to date')
                ->descriptionIcon($overdueCount > 0 ? 'heroicon-m-clock' : 'heroicon-m-user-group')
                ->icon('heroicon-o-user-plus')
                ->color($overdueCount > 0 ? 'danger' : 'primary')
                ->url(LeadResource::getUrl('index'));
        }

        return $stats;
    }
}
