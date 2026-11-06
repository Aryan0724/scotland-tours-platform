<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Domain\Booking\Models\Booking;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\DocumentActions;

use function Elegantly\Invoices\format_money;

use Elegantly\Invoices\Models\Invoice;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Every receipt sent to this customer, newest first. */
class ReceiptsRelationManager extends RelationManager
{
    protected static string $relationship = 'receipts';

    protected static ?string $title = 'Receipts';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('invoiceable'))
            ->columns([
                TextColumn::make('serial_number')->label('Receipt')->weight('semibold')->searchable(),
                TextColumn::make('created_at')->label('Issued')->dateTime('j M Y'),
                TextColumn::make('booking')->label('Booking')
                    ->state(fn (Invoice $r): ?string => $r->invoiceable instanceof Booking ? $r->invoiceable->reference : null)
                    ->url(fn (Invoice $r): ?string => $r->invoiceable instanceof Booking ? BookingResource::getUrl('view', ['record' => $r->invoiceable]) : null),
                TextColumn::make('total_amount')->label('Total')->state(fn (Invoice $r): ?string => format_money($r->total_amount, 'en_GB'))->alignEnd(),
                TextColumn::make('state')->label('Status')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
            ])
            ->recordActions([DocumentActions::receipt()])
            ->emptyStateHeading('No receipts yet');
    }
}
