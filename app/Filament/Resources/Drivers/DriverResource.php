<?php

declare(strict_types=1);

namespace App\Filament\Resources\Drivers;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\Drivers\Pages\CreateDriver;
use App\Filament\Resources\Drivers\Pages\EditDriver;
use App\Filament\Resources\Drivers\Pages\ListDrivers;
use App\Filament\Resources\Drivers\Pages\ViewDriver;
use App\Filament\Resources\Drivers\RelationManagers\BookingsRelationManager;
use App\Filament\Resources\Drivers\RelationManagers\ShiftsRelationManager;
use App\Filament\Resources\Drivers\RelationManagers\UnavailabilitiesRelationManager;
use App\Filament\Resources\Shared\DocumentsRelationManager;
use App\Filament\Support\NavigationGroup;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Drivers: profiles, documents, availability and earnings (admin guide section 6). */
class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Fleet;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'first_name';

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
            Section::make('Status')->columnSpan(1)->schema([
                ToggleButtons::make('status')->options(DriverStatus::class)->default(DriverStatus::Inactive)->inline()->required()
                    ->helperText('New drivers start inactive. Activate once their documents are checked.'),
                SpatieMediaLibraryFileUpload::make('photo')->collection('photo')->image()->avatar()->label('Photo (shown to customers)'),
            ]),
        ]);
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
            Section::make('This month')->columnSpan(1)->schema([
                TextEntry::make('trips_month')->label('Completed trips')
                    ->state(fn (Driver $r): int => $r->bookings()->where('status', BookingStatus::Completed)->where('completed_at', '>=', now()->startOfMonth())->count()),
                TextEntry::make('value_month')->label('Trip value')
                    ->state(fn (Driver $r): string => Money::pence((int) $r->bookings()->where('status', BookingStatus::Completed)->where('completed_at', '>=', now()->startOfMonth())->sum('total_pence'))->format()),
                TextEntry::make('upcoming')->label('Upcoming jobs')
                    ->state(fn (Driver $r): int => $r->bookings()->whereIn('status', [BookingStatus::Assigned, BookingStatus::Accepted])->where('pickup_at', '>=', now())->count()),
            ]),
        ]);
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
