<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\RelationManagers;

use App\Filament\Resources\PartnerStatements\PartnerStatementResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The partner's monthly statements; approving and sending happens on the statements page. */
class StatementsRelationManager extends RelationManager
{
    protected static string $relationship = 'statements';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('period_start', 'desc')
            ->columns([
                TextColumn::make('number'),
                TextColumn::make('period_start')->label('Month')->date('F Y'),
                TextColumn::make('bookings_count')->label('Trips'),
                TextColumn::make('commission_pence')->label('Commission')->money('GBP', divideBy: 100),
                TextColumn::make('invoice_total_pence')->label('Invoice')->money('GBP', divideBy: 100),
                TextColumn::make('status')->badge(),
            ])
            ->headerActions([
                Action::make('all')->label('Open statements')->url(fn (): string => PartnerStatementResource::getUrl('index', [
                    'tableFilters' => ['partner_id' => ['value' => $this->getOwnerRecord()->getKey()]],
                ])),
            ]);
    }
}
