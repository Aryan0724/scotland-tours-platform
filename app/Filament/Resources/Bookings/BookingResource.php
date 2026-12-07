<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings;

use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingChangeRequest;
use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Resources\Bookings\Pages\EditBooking;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\Bookings\RelationManagers\ChangeRequestsRelationManager;
use App\Filament\Resources\Bookings\RelationManagers\MessagesRelationManager;
use App\Filament\Resources\Bookings\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Bookings\RelationManagers\ReceiptsRelationManager;
use App\Filament\Resources\Bookings\RelationManagers\StatusChangesRelationManager;
use App\Filament\Resources\Bookings\Schemas\BookingForm;
use App\Filament\Resources\Bookings\Schemas\BookingInfolist;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Bookings;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function form(Schema $schema): Schema
    {
        return BookingForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BookingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ChangeRequestsRelationManager::class,
            PaymentsRelationManager::class,
            ReceiptsRelationManager::class,
            MessagesRelationManager::class,
            StatusChangesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'create' => CreateBooking::route('/create'),
            'view' => ViewBooking::route('/{record}'),
            'edit' => EditBooking::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['customer', 'driver', 'vehicleType', 'partner'])
            ->withCount([
                'changeRequests as pending_change_requests_count' => fn (Builder $query) => $query->where('status', ChangeRequestStatus::Pending),
                'changeRequests as approved_change_requests_count' => fn (Builder $query) => $query->where('status', ChangeRequestStatus::Approved),
            ]);
    }

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['reference', 'customer.name', 'customer.email', 'customer.phone', 'lead_passenger_name', 'flight_number'];
    }

    /** @return array<string, string> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Booking $record */
        return [
            'Customer' => $record->customer->name,
            'Pick-up' => $record->pickup_at->format('D j M Y, H:i'),
            'Status' => $record->status->getLabel(),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $unassigned = Booking::query()->needsDriver()->where('pickup_at', '<=', now()->addDays(2))->count();
        $pendingChanges = BookingChangeRequest::query()->where('status', ChangeRequestStatus::Pending)->count();
        $total = $unassigned + $pendingChanges;

        return $total > 0 ? (string) $total : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $unassigned = Booking::query()->needsDriver()->where('pickup_at', '<=', now()->addDays(2))->count();

        return $unassigned > 0 ? 'danger' : 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        $unassigned = Booking::query()->needsDriver()->where('pickup_at', '<=', now()->addDays(2))->count();
        $pendingChanges = BookingChangeRequest::query()->where('status', ChangeRequestStatus::Pending)->count();

        $parts = array_filter([
            $unassigned > 0 ? "{$unassigned} needing a driver in the next 48 hours" : null,
            $pendingChanges > 0 ? "{$pendingChanges} change requests waiting for review" : null,
        ]);

        return $parts !== [] ? implode(' · ', $parts) : 'Bookings';
    }
}
