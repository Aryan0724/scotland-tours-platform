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
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Next trips';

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
                TextColumn::make('pickup_at')->label('When')->dateTime('D j M, H:i'),
                TextColumn::make('reference'),
                TextColumn::make('customer.name')->label('Customer'),
                TextColumn::make('journey')->state(fn (Booking $r): string => $r->journeyLabel())->limit(50),
                TextColumn::make('driver.name')->label('Driver')->placeholder('Needs a driver')->color(fn (Booking $r): ?string => $r->driver_id ? null : 'danger'),
                TextColumn::make('status')->badge(),
            ])
            ->recordUrl(fn (Booking $r): string => BookingResource::getUrl('view', ['record' => $r]));
    }
}
