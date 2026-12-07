<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Pages;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingChangeRequest;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Create booking'),
        ];
    }

    public function getTabs(): array
    {
        $active = [BookingStatus::Completed, BookingStatus::Cancelled, BookingStatus::Refunded];

        return [
            'upcoming' => Tab::make('Upcoming')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('pickup_at', '>=', now()->startOfDay())->whereNotIn('status', $active)),
            'new' => Tab::make('New')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('created_at', '>=', now()->subDay()))
                ->badge(static fn (): int => Booking::query()->where('created_at', '>=', now()->subDay())->count()),
            'unassigned' => Tab::make('Unassigned')
                ->modifyQueryUsing(fn (Builder $query) => $query->needsDriver()->where('pickup_at', '>=', now()->subHours(2)))
                ->badge(static fn (): int => Booking::query()->needsDriver()->where('pickup_at', '>=', now()->subHours(2))->count())
                ->badgeColor('danger'),
            'change_requests' => Tab::make('Change requests')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('changeRequests', fn (Builder $q) => $q->where('status', ChangeRequestStatus::Pending)))
                ->badge(static fn (): int => BookingChangeRequest::query()->where('status', ChangeRequestStatus::Pending)->count())
                ->badgeColor('warning'),
            'pending' => Tab::make('Pending payment')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Pending)),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Completed)->reorder('pickup_at', 'desc')),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Refunded])->reorder('pickup_at', 'desc')),
            'all' => Tab::make('All')->modifyQueryUsing(fn (Builder $query) => $query->reorder('pickup_at', 'desc')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'upcoming';
    }
}
