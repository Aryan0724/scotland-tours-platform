<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Document;
use App\Domain\Fleet\Models\Driver;
use App\Filament\Resources\Bookings\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * The operations desk (admin guide section 5, "Dispatch"): every trip for today and
 * tomorrow, unassigned ones first, with drivers on shift and any document problems.
 * Dispatch is manual in phase 1; automatic dispatch comes later.
 */
class Dispatch extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Bookings;

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Dispatch';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(Permission::BookingsAssignDriver);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Booking::query()->needsDriver()->whereBetween('pickup_at', [now(), now()->addDay()->endOfDay()])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Booking::query()
                ->with(['customer', 'driver', 'vehicle', 'vehicleType'])
                ->whereBetween('pickup_at', [now()->subHours(2), now()->addDay()->endOfDay()])
                ->whereNotIn('status', [BookingStatus::Pending, BookingStatus::Cancelled, BookingStatus::Refunded, BookingStatus::Completed])
                // Unassigned first, then by time.
                ->orderByRaw('CASE WHEN driver_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('pickup_at'))
            ->poll('30s')
            ->paginated(false)
            ->columns([
                TextColumn::make('pickup_at')->label('Time')->dateTime('H:i')->weight('semibold')
                    ->description(fn (Booking $r): string => $r->pickup_at->isToday() ? 'Today' : 'Tomorrow'),
                TextColumn::make('reference')->url(fn (Booking $r): string => BookingResource::getUrl('view', ['record' => $r])),
                TextColumn::make('journey')->state(fn (Booking $r): string => $r->journeyLabel())->wrap()
                    ->description(fn (Booking $r): ?string => $r->flight_number ? "Flight {$r->flight_number}" : null),
                TextColumn::make('vehicleType.name')->label('Car')->badge()->color('gray')
                    ->description(fn (Booking $r): string => "{$r->passengers} pax · {$r->luggage} cases"),
                TextColumn::make('driver.name')->label('Driver')->placeholder('Needs a driver')
                    ->color(fn (Booking $r): ?string => $r->driver_id ? null : 'danger')
                    ->description(fn (Booking $r): ?string => $r->vehicle?->registration),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                SelectFilter::make('day')->options(['today' => 'Today', 'tomorrow' => 'Tomorrow'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'today' => $query->onDay(Carbon::today()),
                        'tomorrow' => $query->onDay(Carbon::tomorrow()),
                        default => $query,
                    }),
                SelectFilter::make('assigned')->label('Driver')->options(['no' => 'Needs a driver', 'yes' => 'Has a driver'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'no' => $query->whereNull('driver_id'),
                        'yes' => $query->whereNotNull('driver_id'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                BookingActions::assignDriver(),
                BookingActions::unassignDriver(),
            ])
            ->emptyStateHeading('Nothing to dispatch')
            ->emptyStateDescription('No confirmed trips in the next two days.');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Section::make('Trips: today and tomorrow')->columnSpan(['lg' => 2])->schema([EmbeddedTable::make()]),
                Grid::make(1)->columnSpan(['lg' => 1])->schema([
                    Section::make('Drivers on shift now')->compact()->schema([
                        TextEntry::make('on_shift')->hiddenLabel()->state(fn (): HtmlString => $this->driversOnShift()),
                    ]),
                    Section::make('Document problems')->compact()->schema([
                        TextEntry::make('documents')->hiddenLabel()->state(fn (): HtmlString => $this->documentProblems()),
                    ]),
                ]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newBooking')->label('Phone booking')->icon(Heroicon::OutlinedPhone)
                ->url(BookingResource::getUrl('create'))->visible(fn (): bool => BookingResource::canCreate()),
        ];
    }

    private function driversOnShift(): HtmlString
    {
        $now = Carbon::now();
        $drivers = Driver::query()->where('status', DriverStatus::Active)->with(['shifts', 'unavailabilities', 'vehicle'])->orderBy('first_name')->get()
            ->filter(fn (Driver $d): bool => $d->isWithinShift($now) && ! $d->isUnavailableAt($now));

        if ($drivers->isEmpty()) {
            return new HtmlString('<span class="text-gray-500">No drivers on shift right now.</span>');
        }

        $busy = Booking::query()->whereIn('driver_id', $drivers->pluck('id'))
            ->whereIn('status', [BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress])
            ->pluck('driver_id')->all();

        $rows = $drivers->map(fn (Driver $d): string => sprintf(
            '<li style="display:flex;justify-content:space-between;padding:3px 0"><a href="%s">%s</a><span style="color:%s">%s</span></li>',
            e(DriverResource::getUrl('view', ['record' => $d])),
            e($d->name.($d->vehicle ? ' · '.$d->vehicle->registration : '')),
            in_array($d->id, $busy, true) ? 'var(--warning-600)' : 'var(--success-600)',
            in_array($d->id, $busy, true) ? 'On a job' : 'Free',
        ))->implode('');

        return new HtmlString("<ul>{$rows}</ul>");
    }

    private function documentProblems(): HtmlString
    {
        $docs = Document::query()->with('documentable')->whereDate('expires_on', '<=', now()->addDays(7))->orderBy('expires_on')->limit(10)->get();
        if ($docs->isEmpty()) {
            return new HtmlString('<span style="color:var(--success-600)">All documents are in date.</span>');
        }

        $rows = $docs->map(function (Document $doc): string {
            $owner = $doc->documentable;
            $name = $owner instanceof Driver ? $owner->name : ($owner?->registration ?? 'Unknown');
            $expired = $doc->isExpiredOn(now());

            return sprintf(
                '<li style="padding:3px 0"><strong>%s</strong>: %s <span style="color:%s">%s %s</span></li>',
                e($name), e($doc->type->getLabel()), $expired ? 'var(--danger-600)' : 'var(--warning-600)',
                $expired ? 'expired' : 'expires', e($doc->expires_on->format('j M')),
            );
        })->implode('');

        return new HtmlString("<ul>{$rows}</ul>");
    }
}
