<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Domain\Booking\Models\Booking;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The customer's bookings, one row per booking: a return trip is shown on its outward
 * booking's row rather than as a second row, with the receipt that covers both.
 */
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
            ->modifyQueryUsing(fn ($query) => $query->whereNull('return_of_id')->with(['driver', 'returnLeg', 'receipts']))
            ->defaultSort('pickup_at', 'desc')
            ->columns([
                TextColumn::make('reference')->weight('semibold')->searchable(),
                TextColumn::make('pickup_at')->label('Pick-up')->dateTime('D j M Y, H:i')
                    ->description(fn (Booking $r): ?string => $r->returnLeg ? 'Return '.$r->returnLeg->pickup_at->timezone(config('app.timezone'))->format('D j M, H:i') : null),
                TextColumn::make('journey')->state(fn (Booking $r): string => $r->journeyLabel())->limit(60)
                    ->description(fn (Booking $r): ?string => $r->returnLeg ? 'Return trip '.$r->returnLeg->reference : null),
                TextColumn::make('status')->badge()
                    ->description(fn (Booking $r): ?string => $r->returnLeg && $r->returnLeg->status !== $r->status ? 'Return: '.$r->returnLeg->status->getLabel() : null),
                TextColumn::make('driver.name')->label('Driver')->placeholder('-'),
                TextColumn::make('total_pence')->label('Value')->money('GBP', divideBy: 100)
                    ->description(fn (Booking $r): string => $r->paid_pence >= $r->total_pence && $r->total_pence > 0 ? 'Paid' : 'Paid '.Money::pence($r->paid_pence)->format()),
                TextColumn::make('receipt')->label('Receipt')->state(fn (Booking $r): ?string => $r->receipts->first()?->serial_number)->placeholder('-'),
            ])
            ->recordActions([
                Action::make('open')->icon('heroicon-o-arrow-top-right-on-square')->url(fn (Booking $r): string => BookingResource::getUrl('view', ['record' => $r])),
            ]);
    }
}
