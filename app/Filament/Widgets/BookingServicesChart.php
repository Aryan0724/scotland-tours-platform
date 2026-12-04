<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Booking\Models\Booking;
use App\Domain\Pricing\Engine\ServiceType;
use App\Support\Auth\Permission;
use Filament\Widgets\ChartWidget;

/** Breakdown of bookings across executive service disciplines. */
class BookingServicesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Revenue by Service Discipline';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = [
        'xl' => 1,
    ];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::DashboardView);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $breakdown = Booking::query()->revenue()
            ->toBase()
            ->selectRaw('service_type, COUNT(*) as qty, SUM(total_pence) as revenue')
            ->groupBy('service_type')
            ->get()
            ->keyBy('service_type');

        $labels = [
            'Airport & FBO Transfers',
            'Curated Private Tours',
            'Hourly Chauffeur Hire',
        ];

        $transferRow = $breakdown->get(ServiceType::Transfer->value);
        $tourRow = $breakdown->get(ServiceType::Tour->value);
        $hourlyRow = $breakdown->get(ServiceType::Hourly->value);

        $transferRev = round((int) ($transferRow !== null ? $transferRow->revenue : 0) / 100, 2);
        $tourRev = round((int) ($tourRow !== null ? $tourRow->revenue : 0) / 100, 2);
        $hourlyRev = round((int) ($hourlyRow !== null ? $hourlyRow->revenue : 0) / 100, 2);

        // If revenue is 0 across all disciplines, fallback to journey count (never fabricated figures)
        if (($transferRev + $tourRev + $hourlyRev) <= 0) {
            $transferCount = (int) ($transferRow !== null ? $transferRow->qty : 0);
            $tourCount = (int) ($tourRow !== null ? $tourRow->qty : 0);
            $hourlyCount = (int) ($hourlyRow !== null ? $hourlyRow->qty : 0);
            $values = [$transferCount, $tourCount, $hourlyCount];
        } else {
            $values = [$transferRev, $tourRev, $hourlyRev];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Distribution',
                    'data' => $values,
                    'backgroundColor' => [
                        '#1E4A3B', // Scottish Pine
                        '#C59B27', // Highland Gold
                        '#1B7A53', // Emerald Chauffeur
                    ],
                    'hoverBackgroundColor' => [
                        '#14382C',
                        '#A57F1E',
                        '#156242',
                    ],
                    'borderColor' => '#FFFFFF',
                    'borderWidth' => 2,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
