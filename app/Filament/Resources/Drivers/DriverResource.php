<?php

declare(strict_types=1);

namespace App\Filament\Resources\Drivers;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Fleet\Enums\DriverPayModel;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Support\DriverLedger;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Drivers\Pages\CreateDriver;
use App\Filament\Resources\Drivers\Pages\EditDriver;
use App\Filament\Resources\Drivers\Pages\ListDrivers;
use App\Filament\Resources\Drivers\Pages\ViewDriver;
use App\Filament\Resources\Drivers\RelationManagers\BookingsRelationManager;
use App\Filament\Resources\Drivers\RelationManagers\LedgerRelationManager;
use App\Filament\Resources\Drivers\RelationManagers\ShiftsRelationManager;
use App\Filament\Resources\Drivers\RelationManagers\UnavailabilitiesRelationManager;
use App\Filament\Resources\Shared\DocumentsRelationManager;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Drivers: profiles, documents, availability and earnings (admin guide section 6). */
class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Fleet;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'first_name';

    /** @return Builder<Driver> */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['vehicle', 'wallet']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Driver')->columnSpan(2)->columns(2)->schema([
                TextInput::make('first_name')->required(),
                TextInput::make('last_name')->required(),
                TextInput::make('phone')->tel()->required(),
                TextInput::make('email')->email()->helperText('Used to sign in to the driver app.')->required(),
                TextInput::make('address')->columnSpanFull(),
                TextInput::make('phv_badge_number')->label('PHV badge number'),
                TextInput::make('licensing_authority')->label('Licensing council')->placeholder('City of Edinburgh Council'),
                DatePicker::make('joined_on')->label('Joined'),
                Select::make('vehicle_id')
                    ->label('Usual vehicle')
                    ->options(fn (): array => Vehicle::query()->orderBy('registration')->get()->mapWithKeys(fn (Vehicle $v): array => [$v->id => $v->label()])->all())
                    ->searchable(),
                Textarea::make('notes')->rows(3)->columnSpanFull(),
            ]),
            Group::make([
                Section::make('Status')->schema([
                    ToggleButtons::make('status')->options(DriverStatus::class)->default(DriverStatus::Inactive)->inline()->required()
                        ->helperText('New drivers start inactive. Activate once their documents are checked.'),
                    SpatieMediaLibraryFileUpload::make('photo')->collection('photo')->image()->avatar()->label('Photo (shown to customers)'),
                ]),
                Section::make('Pay')
                    ->visible(fn (): bool => (bool) auth()->user()?->can(Permission::FleetPayManage))
                    ->schema([
                        ToggleButtons::make('pay_model')->label('Paid by')->options(DriverPayModel::class)->default(DriverPayModel::Percentage)->live()->required(),
                        TextInput::make('pay_rate')
                            ->label(fn (Get $get): string => match (self::payModel($get('pay_model'))) {
                                DriverPayModel::Percentage => 'Share of fare before VAT',
                                DriverPayModel::PerTrip => 'Amount per trip',
                                DriverPayModel::Hourly => 'Hourly rate',
                            })
                            ->prefix(fn (Get $get): ?string => self::payModel($get('pay_model')) === DriverPayModel::Percentage ? null : '£')
                            ->suffix(fn (Get $get): ?string => match (self::payModel($get('pay_model'))) {
                                DriverPayModel::Percentage => '%',
                                DriverPayModel::PerTrip => 'per trip',
                                DriverPayModel::Hourly => 'an hour',
                            })
                            ->numeric()->minValue(0)->step(0.01)->required()
                            ->maxValue(fn (Get $get): ?int => self::payModel($get('pay_model')) === DriverPayModel::Percentage ? 100 : null)
                            // Basis points and pence are both hundredths, so one field serves all three.
                            ->formatStateUsing(fn ($state): ?string => $state === null ? null : number_format(((int) $state) / 100, 2, '.', ''))
                            ->dehydrateStateUsing(fn ($state): int => (int) round(((float) $state) * 100))
                            ->helperText('Each completed trip adds this to the driver\'s ledger for approval.'),
                    ]),
            ])->columnSpan(1),
        ]);
    }

    private static function payModel(mixed $state): DriverPayModel
    {
        return $state instanceof DriverPayModel ? $state : (DriverPayModel::tryFrom((string) $state) ?? DriverPayModel::Percentage);
    }

    public static function payPlan(Driver $driver): string
    {
        $rate = (int) $driver->pay_rate;
        if ($rate === 0) {
            return 'Not set';
        }

        return match ($driver->pay_model ?? DriverPayModel::Percentage) {
            DriverPayModel::Percentage => rtrim(rtrim(number_format($rate / 100, 2), '0'), '.').'% of fare before VAT',
            DriverPayModel::PerTrip => Money::pence($rate)->format().' per trip',
            DriverPayModel::Hourly => Money::pence($rate)->format().' an hour',
        };
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Driver')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('status')->badge(),
                TextEntry::make('phone')->copyable(),
                TextEntry::make('email')->copyable(),
                TextEntry::make('phv_badge_number')->label('PHV badge')->placeholder('-'),
                TextEntry::make('licensing_authority')->label('Council')->placeholder('-'),
                TextEntry::make('vehicle')->label('Vehicle')->state(fn (Driver $r): ?string => $r->vehicle?->label())->placeholder('None linked'),
                TextEntry::make('user_id')->label('Driver app')->state(fn (Driver $r): string => $r->user_id ? 'Login created' : 'No login yet'),
            ]),
            Group::make([
                Section::make('This month')->schema([
                    TextEntry::make('trips_month')->label('Completed trips')
                        ->state(fn (Driver $r): int => $r->bookings()->where('status', BookingStatus::Completed)->where('completed_at', '>=', now()->startOfMonth())->count()),
                    TextEntry::make('value_month')->label('Trip value')
                        ->state(fn (Driver $r): string => Money::pence((int) $r->bookings()->where('status', BookingStatus::Completed)->where('completed_at', '>=', now()->startOfMonth())->sum('total_pence'))->format()),
                    TextEntry::make('upcoming')->label('Upcoming jobs')
                        ->state(fn (Driver $r): int => $r->bookings()->whereIn('status', [BookingStatus::Assigned, BookingStatus::Accepted])->where('pickup_at', '>=', now())->count()),
                ]),
                Section::make('Pay')
                    ->visible(fn (Driver $record): bool => (bool) auth()->user()?->can('viewPay', $record))
                    ->schema([
                        TextEntry::make('pay_plan')->label('Pay')->state(fn (Driver $r): string => self::payPlan($r))
                            ->color(fn (Driver $r): ?string => (int) $r->pay_rate === 0 ? 'danger' : null),
                        TextEntry::make('ledger_balance')->label('Balance')
                            ->state(fn (Driver $r): string => self::balanceLabel(app(DriverLedger::class)->summary($r)['balance_pence'])),
                        TextEntry::make('ledger_pending')->label('Awaiting approval')
                            ->state(function (Driver $r): string {
                                $s = app(DriverLedger::class)->summary($r);

                                return $s['pending_count'] === 0 ? 'Nothing' : Money::pence($s['pending_pence'])->format()." ({$s['pending_count']} trips)";
                            }),
                    ]),
            ])->columnSpan(1),
        ]);
    }

    public static function balanceLabel(int $pence): string
    {
        return match (true) {
            $pence > 0 => Money::pence($pence)->format().' owed to driver',
            $pence < 0 => Money::pence(-$pence)->format().' owed by driver',
            default => 'Settled',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['vehicle', 'documents', 'media']))
            ->defaultSort('first_name')
            ->columns([
                SpatieMediaLibraryImageColumn::make('photo')->collection('photo')->circular()->label(''),
                TextColumn::make('name')->label('Name')->searchable(['first_name', 'last_name'])->sortable(['first_name'])->weight('semibold'),
                TextColumn::make('phone')->copyable(),
                TextColumn::make('vehicle.registration')->label('Vehicle')->placeholder('-'),
                TextColumn::make('status')->badge(),
                TextColumn::make('documents_state')
                    ->label('Documents')
                    ->state(function (Driver $r): string {
                        $expired = $r->documents->filter(fn ($d) => $d->isExpiredOn(now()))->count();
                        $soon = $r->documents->filter(fn ($d) => $d->expiresWithinDays(30))->count();

                        return $expired ? "{$expired} expired" : ($soon ? "{$soon} expiring" : 'OK');
                    })
                    ->badge()
                    ->color(fn (string $state): string => str_contains($state, 'expired') ? 'danger' : (str_contains($state, 'expiring') ? 'warning' : 'success')),
            ])
            ->filters([SelectFilter::make('status')->options(DriverStatus::options())])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
            ShiftsRelationManager::class,
            UnavailabilitiesRelationManager::class,
            LedgerRelationManager::class,
            BookingsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDrivers::route('/'),
            'create' => CreateDriver::route('/create'),
            'view' => ViewDriver::route('/{record}'),
            'edit' => EditDriver::route('/{record}/edit'),
        ];
    }
}
