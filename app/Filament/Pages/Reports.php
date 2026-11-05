<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Booking\Support\BookingReport;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Financial, operational and sales reports for a chosen period (admin guide section 11).
 * Each section shows only if the user has the matching report permission.
 */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Reports;

    protected static ?string $title = 'Reports';

    /** @var array<string, mixed>|null */
    public ?array $period = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u !== null && ($u->can(Permission::ReportsFinancial) || $u->can(Permission::ReportsOperational) || $u->can(Permission::ReportsCrmOwn) || $u->can(Permission::CrmViewAll));
    }

    public function mount(): void
    {
        $this->periodForm->fill(['preset' => 'this_month', 'from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]);
    }

    public function periodForm(Schema $schema): Schema
    {
        return $schema->columns(3)->statePath('period')->components([
            Select::make('preset')->label('Period')->live()
                ->options(['this_month' => 'This month', 'last_month' => 'Last month', 'last_30' => 'Last 30 days', 'this_year' => 'This year', 'custom' => 'Custom'])
                ->afterStateUpdated(function (?string $state, Set $set): void {
                    [$from, $to] = match ($state) {
                        'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
                        'last_30' => [now()->subDays(29), now()],
                        'this_year' => [now()->startOfYear(), now()],
                        default => [now()->startOfMonth(), now()],
                    };
                    if ($state !== 'custom') {
                        $set('from', $from->toDateString());
                        $set('to', $to->toDateString());
                    }
                }),
            DatePicker::make('from')->live()->required(),
            DatePicker::make('to')->live()->afterOrEqual('from')->required(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $u = auth()->user();
        $financial = $u->can(Permission::ReportsFinancial);
        $operational = $u->can(Permission::ReportsOperational) || $financial;
        $sales = $u->can(Permission::CrmViewAll) || $u->can(Permission::ReportsCrmOwn);

        return $schema->components([
            Section::make()->schema([EmbeddedSchema::make('periodForm')]),
            Section::make('Money')->visible($financial)->schema([
                TextEntry::make('summary')->hiddenLabel()->state(fn (): HtmlString => $this->summaryHtml()),
            ]),
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('By booking source')->visible($operational)->schema([
                    TextEntry::make('source')->hiddenLabel()->state(fn (): HtmlString => $this->tableHtml($this->report()->bySource(), $financial)),
                ]),
                Section::make('By car type')->visible($operational)->schema([
                    TextEntry::make('vehicle')->hiddenLabel()->state(fn (): HtmlString => $this->tableHtml($this->report()->byVehicleType(), $financial)),
                ]),
                Section::make('Drivers: completed trips')->visible($operational)->schema([
                    TextEntry::make('drivers')->hiddenLabel()->state(fn (): HtmlString => $this->tableHtml($this->report()->byDriver(), $financial)),
                ]),
                Section::make('Hotels and partners')->visible($financial)->schema([
                    TextEntry::make('partners')->hiddenLabel()->state(fn (): HtmlString => $this->tableHtml($this->report()->byPartner(), true)),
                ]),
            ]),
            Section::make('Leads')->visible($sales)->schema([
                TextEntry::make('leads')->hiddenLabel()->state(function () use ($u): HtmlString {
                    $l = $this->report()->leads($u->can(Permission::CrmViewAll) ? null : $u);

                    return $this->cards([
                        'New leads' => (string) $l['leads'],
                        'Converted' => (string) $l['converted'],
                        'Lost' => (string) $l['lost'],
                        'Conversion rate' => rtrim(rtrim(number_format($l['rate_bps'] / 100, 1), '0'), '.').'%',
                    ]);
                }),
            ]),
        ]);
    }

    private function report(): BookingReport
    {
        $tz = config('app.timezone');
        $from = CarbonImmutable::parse($this->period['from'] ?? now()->startOfMonth(), $tz)->startOfDay();
        $to = CarbonImmutable::parse($this->period['to'] ?? now(), $tz)->endOfDay();

        return new BookingReport($from, $to->lessThan($from) ? $from->endOfDay() : $to);
    }

    private function summaryHtml(): HtmlString
    {
        $s = $this->report()->summary();

        return $this->cards([
            'Bookings' => (string) $s['bookings'],
            'Booked value' => Money::pence($s['value'])->format(),
            'Refunded' => Money::pence($s['refunds'])->format(),
            'Net' => Money::pence($s['net'])->format(),
            'Average booking' => Money::pence($s['average'])->format(),
            'Cancelled' => (string) $s['cancelled'],
        ]);
    }

    /** @param array<string, string> $cards */
    private function cards(array $cards): HtmlString
    {
        $html = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px">';
        foreach ($cards as $label => $value) {
            $html .= '<div><div style="font-size:12px;color:var(--gray-500)">'.e($label).'</div><div style="font-size:22px;font-weight:600">'.e($value).'</div></div>';
        }

        return new HtmlString($html.'</div>');
    }

    /** @param list<array{label: string, bookings: int, value: int}> $rows */
    private function tableHtml(array $rows, bool $showValue): HtmlString
    {
        if ($rows === []) {
            return new HtmlString('<span style="color:var(--gray-500)">No bookings in this period.</span>');
        }

        $html = '<table style="width:100%;font-size:14px"><thead><tr style="color:var(--gray-500);text-align:left"><th style="padding:4px 0">Name</th><th style="text-align:right">Trips</th>'
            .($showValue ? '<th style="text-align:right">Value</th>' : '').'</tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr style="border-top:1px solid var(--gray-200)"><td style="padding:6px 0">'.e($r['label']).'</td><td style="text-align:right">'.$r['bookings'].'</td>'
                .($showValue ? '<td style="text-align:right">'.e(Money::pence($r['value'])->format()).'</td>' : '').'</tr>';
        }

        return new HtmlString($html.'</tbody></table>');
    }
}
