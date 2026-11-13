<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments;

use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Read-only, business-wide ledger of every charge and refund across all bookings. The
 * per-booking view handles taking money and refunding; this is the finance oversight list —
 * reconcile against the provider, find failed or pending payments, filter and total.
 * Nothing here is editable.
 */
class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $slug = 'payments';

    protected static ?string $modelLabel = 'payment';

    protected static ?string $pluralModelLabel = 'payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Reports;

    protected static ?int $navigationSort = 3;

    // The per-booking payments list is gated on "view bookings"; this business-wide ledger is a
    // finance view, so it needs the financial-reports permission instead.
    public static function canViewAny(): bool
    {
        return Auth::user()?->can(Permission::ReportsFinancial) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('created_at')->label('When')->dateTime('D j M Y, H:i'),
            TextEntry::make('booking.reference')->label('Booking')->placeholder('-'),
            TextEntry::make('kind')->label('Type')->badge(),
            TextEntry::make('status')->label('Status')->badge(),
            TextEntry::make('amount_pence')->label('Amount')->state(fn (Payment $r): string => Money::pence($r->amount_pence)->format()),
            TextEntry::make('method')->label('Method')->placeholder('-'),
            TextEntry::make('provider')->label('Provider')->placeholder('-'),
            TextEntry::make('provider_reference')->label('Provider reference')->placeholder('-')->copyable(),
            TextEntry::make('processor.name')->label('Taken by')->placeholder('System'),
            TextEntry::make('reason')->label('Reason')->placeholder('-')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['booking', 'processor']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('booking.reference')->label('Booking')->searchable()->placeholder('-'),
                TextColumn::make('kind')->label('Type')->badge(),
                TextColumn::make('amount_pence')->label('Amount')->alignEnd()->sortable()
                    ->formatStateUsing(fn (int $state): string => Money::pence($state)->format()),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('method')->label('Method')->placeholder('-')->toggleable(),
                TextColumn::make('provider_reference')->label('Reference')->searchable()->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('processor.name')->label('Taken by')->placeholder('System')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Type')->options(PaymentKind::options()),
                SelectFilter::make('status')->label('Status')->options(PaymentRecordStatus::options()),
                SelectFilter::make('method')->label('Method')
                    ->options(fn (): array => Payment::query()->whereNotNull('method')->distinct()->orderBy('method')->pluck('method', 'method')->all()),
                Filter::make('date')->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $d) => $query->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $query, $d) => $query->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPayments::route('/')];
    }
}
