<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Charges and refunds for the booking. Read-only: money moves through booking actions and the gateway. */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['processor']))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('j M Y, H:i'),
                TextColumn::make('kind')->badge(),
                TextColumn::make('amount_pence')->label('Amount')->money('GBP', divideBy: 100),
                TextColumn::make('method')->placeholder('-'),
                TextColumn::make('status')->badge(),
                TextColumn::make('provider_reference')->label('Reference')->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reason')->placeholder('-')->wrap(),
                TextColumn::make('processor.name')->label('By')->placeholder('Automatic'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No payments yet');
    }
}
