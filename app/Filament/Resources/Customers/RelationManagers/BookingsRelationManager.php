<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Domain\Booking\Models\Booking;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The customer's bookings, newest first. */
class BookingsRelationManager extends RelationManager
{
    protected static string $relationship = 'bookings';

    protected static ?string $title = 'Bookings';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['driver']))
            ->defaultSort('pickup_at', 'desc')
            ->columns([
                TextColumn::make('reference'),
                TextColumn::make('pickup_at')->label('Pick-up')->dateTime('D j M Y, H:i'),
                TextColumn::make('journey')->state(fn (Booking $r): string => $r->journeyLabel())->limit(60),
                TextColumn::make('status')->badge(),
                TextColumn::make('driver.name')->label('Driver')->placeholder('-'),
                TextColumn::make('total_pence')->label('Value')->money('GBP', divideBy: 100),
            ])
            ->recordActions([
                Action::make('open')->icon('heroicon-o-arrow-top-right-on-square')->url(fn (Booking $r): string => BookingResource::getUrl('view', ['record' => $r])),
            ]);
    }
}
