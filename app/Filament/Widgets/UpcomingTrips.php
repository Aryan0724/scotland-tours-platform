<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Booking\Models\Booking;
use App\Filament\Resources\Bookings\BookingResource;
use App\Support\Auth\Permission;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The next 10 trips, so the team sees what is coming up without opening Dispatch. */
class UpcomingTrips extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Live Journey Dispatch · Next Scheduled Trips';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::BookingsView);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Booking::query()->upcoming()->with(['customer', 'driver', 'vehicleType'])->orderBy('pickup_at')->limit(10))
            ->paginated(false)
            ->columns([
                TextColumn::make('pickup_at')->label('Pickup Time')->dateTime('D j M, H:i')->badge()->color('primary'),
                TextColumn::make('reference')->label('Reference')->copyable()->weight('bold'),
                TextColumn::make('customer.name')->label('Client'),
                TextColumn::make('journey')->label('Route Specification')->state(fn (Booking $r): string => $r->journeyLabel())->limit(50),
                TextColumn::make('vehicleType.name')->label('Vehicle Class')->badge()->color('gray'),
                TextColumn::make('driver.name')->label('Chauffeur Staged')->placeholder('Needs a driver')->color(fn (Booking $r): ?string => $r->driver_id ? 'success' : 'danger'),
                TextColumn::make('status')->label('Dispatch Status')->badge(),
            ])
            ->recordUrl(fn (Booking $r): string => BookingResource::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('No upcoming journeys scheduled')
            ->emptyStateDescription('New website reservations and corporate tour transfers will stage here automatically.')
            ->emptyStateIcon('heroicon-o-calendar-days');
    }
}
