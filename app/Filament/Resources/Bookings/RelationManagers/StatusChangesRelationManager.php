<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\RelationManagers;

use App\Domain\Booking\Models\BookingStatusChange;
use App\Domain\Fleet\Models\Driver;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The booking's status history: who moved it, when, and why. */
class StatusChangesRelationManager extends RelationManager
{
    protected static string $relationship = 'statusChanges';

    protected static ?string $title = 'History';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['actor']))
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, H:i'),
                TextColumn::make('from_status')->label('From')->badge()->placeholder('New'),
                TextColumn::make('to_status')->label('To')->badge(),
                TextColumn::make('actor')
                    ->label('By')
                    ->state(fn (BookingStatusChange $r): string => match (true) {
                        $r->actor instanceof User => $r->actor->name,
                        $r->actor instanceof Driver => 'Driver: '.$r->actor->name,
                        default => 'System',
                    }),
                TextColumn::make('note')->wrap()->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}
