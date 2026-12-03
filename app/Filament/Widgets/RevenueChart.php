<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Booking\Models\Booking;
use App\Support\Auth\Permission;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/** Booked value by pick-up month for the last 12 months. */
class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Monthly Revenue Performance (£)';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 2,
    ];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::DashboardRevenue);
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $start = Carbon::now()->startOfMonth()->subMonthsNoOverflow(11);
        $totals = Booking::query()->revenue()->where('pickup_at', '>=', $start)
            ->get(['pickup_at', 'total_pence'])
            ->groupBy(fn (Booking $b): string => $b->pickup_at->format('Y-m'))
            ->map(fn ($g): int => (int) $g->sum('total_pence'));

        $labels = [];
        $values = [];
        for ($i = 0; $i < 12; $i++) {
            $m = $start->copy()->addMonthsNoOverflow($i);
            $labels[] = $m->format('M y');
            $values[] = round(($totals[$m->format('Y-m')] ?? 0) / 100, 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Gross Booked (£)',
                    'data' => $values,
                    'backgroundColor' => '#1E4A3B',
                    'hoverBackgroundColor' => '#163A2E',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
