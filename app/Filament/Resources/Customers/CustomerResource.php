<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Customer\Actions\EraseCustomerData;
use App\Domain\Customer\Actions\ExportCustomerData;
use App\Domain\Customer\Actions\MergeCustomers;
use App\Domain\Customer\Enums\CustomerTag;
use App\Domain\Customer\Models\Customer;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\BookingsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\ReceiptsRelationManager;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/** Customer records with booking history, tags, merge and block (admin guide section 8). */
class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Customers;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'phone', 'company'];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->notMerged();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Contact')->columnSpan(2)->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('company')->maxLength(120),
                TextInput::make('email')->email()->maxLength(190)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at')->whereNull('merged_into_id'))
                    ->requiredWithout('phone'),
                TextInput::make('phone')->tel()->maxLength(32)->requiredWithout('email'),
                Select::make('country')->options(fn (): array => self::countries())->searchable(),
                TextInput::make('source')->label('How they found us')->maxLength(32),
                Textarea::make('preferences')->rows(2)->placeholder('Prefers an estate car, quiet driver, child seat for a 3-year-old')->columnSpanFull(),
                Textarea::make('notes')->label('Internal notes')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Profile')->columnSpan(1)->schema([
                CheckboxList::make('tags')->options(CustomerTag::class),
                Toggle::make('marketing_opt_in')->label('Happy to receive offers'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Contact')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('company')->placeholder('-'),
                TextEntry::make('email')->copyable()->placeholder('-'),
                TextEntry::make('phone')->copyable()->placeholder('-'),
                TextEntry::make('tags')->badge()->formatStateUsing(fn (string $state): string => CustomerTag::tryFrom($state)?->getLabel() ?? $state)->placeholder('-'),
                TextEntry::make('blocked_at')->label('Blocked')->dateTime('j M Y')->color('danger')->placeholder('No')
                    ->helperText(fn (Customer $r): ?string => $r->blocked_reason),
                TextEntry::make('preferences')->columnSpanFull()->placeholder('-'),
                TextEntry::make('notes')->columnSpanFull()->placeholder('-'),
            ]),
            Section::make('History')->columnSpan(1)->schema([
                TextEntry::make('trips')->label('Completed trips')
                    ->state(fn (Customer $r): int => $r->bookings()->where('status', BookingStatus::Completed)->count()),
                TextEntry::make('spend')->label('Total spend')
                    ->state(fn (Customer $r): string => Money::pence((int) $r->bookings()->where('status', BookingStatus::Completed)->sum('total_pence'))->format()),
                TextEntry::make('last_trip')->label('Last trip')
                    ->state(fn (Customer $r) => $r->bookings()->where('status', BookingStatus::Completed)->max('pickup_at'))
                    ->date('j M Y')->placeholder('Never'),
                TextEntry::make('created_at')->label('Customer since')->date('j M Y'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('bookings')->withMax('bookings', 'pickup_at'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('semibold')
                    ->description(fn (Customer $r): ?string => $r->company),
                TextColumn::make('email')->searchable()->copyable()->toggleable(),
                TextColumn::make('phone')->searchable()->toggleable(),
                TextColumn::make('tags')->badge()->formatStateUsing(fn (string $state): string => CustomerTag::tryFrom($state)?->getLabel() ?? $state)
                    ->color(fn (string $state): string => CustomerTag::tryFrom($state)?->getColor() ?? 'gray'),
                TextColumn::make('bookings_count')->label('Bookings')->sortable()->alignCenter(),
                TextColumn::make('bookings_max_pickup_at')->label('Last trip')->date('j M Y')->sortable()->placeholder('-'),
                TextColumn::make('blocked_at')->label('Blocked')->badge()->color('danger')->formatStateUsing(fn (): string => 'Blocked')->placeholder(''),
            ])
            ->filters([
                SelectFilter::make('tag')
                    ->options(CustomerTag::options())
                    ->query(fn (Builder $query, array $data) => filled($data['value']) ? $query->whereJsonContains('tags', $data['value']) : $query),
                TernaryFilter::make('blocked')->nullable()->attribute('blocked_at'),
                TernaryFilter::make('marketing_opt_in')->label('Marketing opt-in'),
                Filter::make('repeat')->label('Two or more bookings')->query(fn (Builder $query) => $query->has('bookings', '>=', 2)),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(CustomerExporter::class)
                        ->authorize(fn (): bool => auth()->user()->can('export', Customer::class)),
                ]),
            ]);
    }

    /** Header actions on the customer page. */
    public static function mergeAction(): Action
    {
        return Action::make('merge')
            ->label('Merge duplicate')
            ->icon(Heroicon::OutlinedArrowsPointingIn)
            ->color('gray')
            ->authorize(fn (Customer $record): bool => auth()->user()->can('merge', $record))
            ->modalDescription('Bookings and leads from the duplicate move to this customer. Missing details are copied across and the duplicate is archived.')
            ->schema([
                Select::make('duplicate_id')
                    ->label('Duplicate customer')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search, Customer $record): array => Customer::query()
                        ->notMerged()
                        ->whereKeyNot($record->getKey())
                        ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->limit(20)
                        ->get()
                        ->mapWithKeys(fn (Customer $c): array => [$c->id => trim("{$c->name} · ".($c->email ?? $c->phone ?? ''))])
                        ->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::find($value)?->name)
                    ->required(),
            ])
            ->requiresConfirmation()
            ->action(function (array $data, Customer $record, Action $action): void {
                try {
                    app(MergeCustomers::class)->handle($record, Customer::findOrFail($data['duplicate_id']), auth()->user());
                } catch (InvalidArgumentException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Customers merged')->send();
            });
    }

    public static function blockAction(): Action
    {
        return Action::make('block')
            ->label(fn (Customer $record): string => $record->isBlocked() ? 'Unblock' : 'Block')
            ->icon(fn (Customer $record) => $record->isBlocked() ? Heroicon::OutlinedLockOpen : Heroicon::OutlinedNoSymbol)
            ->color(fn (Customer $record): string => $record->isBlocked() ? 'gray' : 'danger')
            ->authorize(fn (Customer $record): bool => auth()->user()->can('block', $record))
            ->modalDescription(fn (Customer $record): string => $record->isBlocked()
                ? 'They will be able to book online again.'
                : 'Blocked customers cannot book online. Staff can still take a booking for them by phone.')
            ->schema(fn (Customer $record): array => $record->isBlocked() ? [] : [
                TextInput::make('reason')->required()->maxLength(190),
            ])
            ->requiresConfirmation()
            ->action(function (array $data, Customer $record): void {
                $record->forceFill($record->isBlocked()
                    ? ['blocked_at' => null, 'blocked_reason' => null]
                    : ['blocked_at' => now(), 'blocked_reason' => $data['reason']])->save();
                Notification::make()->success()->title($record->isBlocked() ? 'Customer blocked' : 'Customer unblocked')->send();
            });
    }

    /** GDPR subject-access request: download everything held about this customer. */
    public static function exportDataAction(): Action
    {
        return Action::make('exportData')
            ->label('Export personal data')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->authorize(fn (): bool => auth()->user()->can('export', Customer::class))
            ->action(function (Customer $record): StreamedResponse {
                $data = app(ExportCustomerData::class)->handle($record);
                activity('security')->performedOn($record)->causedBy(auth()->user())->log('Exported personal data (GDPR)');

                return response()->streamDownload(
                    fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
                    'customer-'.$record->id.'-data.json',
                    ['Content-Type' => 'application/json'],
                );
            });
    }

    /** GDPR erasure: scrub personal data but keep the (now anonymised) booking history. */
    public static function eraseDataAction(): Action
    {
        return Action::make('eraseData')
            ->label('Erase personal data')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (Customer $record): bool => auth()->user()->can('update', $record))
            ->modalHeading('Erase personal data')
            ->modalDescription('Removes this customer\'s name, email, phone and notes for a GDPR erasure request. Their bookings stay for accounting but are anonymised, and any online login is switched off. This cannot be undone.')
            ->schema([
                TextInput::make('confirm')->label('Type ERASE to confirm')->required()->rule('in:ERASE'),
            ])
            ->requiresConfirmation()
            ->action(function (Customer $record): void {
                app(EraseCustomerData::class)->handle($record, auth()->user());
                Notification::make()->success()->title('Personal data erased')->send();
            });
    }

    public static function getRelations(): array
    {
        return [BookingsRelationManager::class, ReceiptsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }

    /** @return array<string, string> */
    private static function countries(): array
    {
        return [
            'GB' => 'United Kingdom', 'US' => 'United States', 'CA' => 'Canada', 'AU' => 'Australia', 'IE' => 'Ireland',
            'DE' => 'Germany', 'FR' => 'France', 'NL' => 'Netherlands', 'ES' => 'Spain', 'IT' => 'Italy', 'CH' => 'Switzerland',
            'SE' => 'Sweden', 'NO' => 'Norway', 'DK' => 'Denmark', 'IN' => 'India', 'CN' => 'China', 'JP' => 'Japan',
            'SG' => 'Singapore', 'AE' => 'United Arab Emirates', 'NZ' => 'New Zealand', 'ZA' => 'South Africa', 'BR' => 'Brazil',
        ];
    }
}
