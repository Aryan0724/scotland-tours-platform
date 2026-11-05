<?php

declare(strict_types=1);

namespace App\Filament\Resources\Vehicles;

use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Vehicle;
use App\Filament\Resources\Shared\DocumentsRelationManager;
use App\Filament\Resources\Vehicles\Pages\CreateVehicle;
use App\Filament\Resources\Vehicles\Pages\EditVehicle;
use App\Filament\Resources\Vehicles\Pages\ListVehicles;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Fleet vehicles with their PHV licence, insurance and MOT (admin guide section 7). */
class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Fleet;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'registration';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Vehicle')->columnSpan(2)->columns(2)->schema([
                Select::make('vehicle_type_id')
                    ->label('Vehicle type')
                    ->relationship('vehicleType', 'name')
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        // Default capacity from the type; staff can lower it for a smaller car.
                        if ($type = VehicleType::find($state)) {
                            $set('passengers', $type->passengers);
                            $set('luggage', $type->luggage);
                        }
                    }),
                TextInput::make('registration')->required()->maxLength(16)->unique(ignoreRecord: true)->extraInputAttributes(['style' => 'text-transform:uppercase']),
                TextInput::make('make')->required()->placeholder('Mercedes-Benz'),
                TextInput::make('model')->required()->placeholder('E-Class'),
                TextInput::make('colour'),
                TextInput::make('year')->numeric()->minValue(1990)->maxValue((int) date('Y') + 1),
                TextInput::make('passengers')->numeric()->minValue(1)->maxValue(60)->required(),
                TextInput::make('luggage')->label('Large cases')->numeric()->minValue(0)->maxValue(60)->required(),
                Textarea::make('notes')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Status')->columnSpan(1)->schema([
                ToggleButtons::make('status')->options(VehicleStatus::class)->default(VehicleStatus::Active)->required()
                    ->helperText('Vehicles in service or off the road cannot be given trips.'),
                SpatieMediaLibraryFileUpload::make('photos')->collection('photos')->image()->multiple()->reorderable()->maxFiles(8),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['vehicleType', 'driver', 'documents', 'media']))
            ->defaultSort('registration')
            ->columns([
                SpatieMediaLibraryImageColumn::make('photos')->collection('photos')->limit(1)->label(''),
                TextColumn::make('registration')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('make')->formatStateUsing(fn (Vehicle $r): string => "{$r->make} {$r->model}")->searchable(['make', 'model']),
                TextColumn::make('vehicleType.name')->label('Type')->badge()->color('gray'),
                TextColumn::make('passengers')->label('Seats')->alignCenter(),
                TextColumn::make('driver.name')->label('Driver')->placeholder('-'),
                TextColumn::make('status')->badge(),
                TextColumn::make('documents_state')
                    ->label('Documents')
                    ->state(function (Vehicle $r): string {
                        $expired = $r->documents->filter(fn ($d) => $d->isExpiredOn(now()))->count();
                        $soon = $r->documents->filter(fn ($d) => $d->expiresWithinDays(30))->count();

                        return $expired ? "{$expired} expired" : ($soon ? "{$soon} expiring" : 'OK');
                    })
                    ->badge()
                    ->color(fn (string $state): string => str_contains($state, 'expired') ? 'danger' : (str_contains($state, 'expiring') ? 'warning' : 'success')),
            ])
            ->filters([
                SelectFilter::make('status')->options(VehicleStatus::options()),
                SelectFilter::make('vehicle_type_id')->label('Type')->relationship('vehicleType', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [DocumentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVehicles::route('/'),
            'create' => CreateVehicle::route('/create'),
            'edit' => EditVehicle::route('/{record}/edit'),
        ];
    }
}
