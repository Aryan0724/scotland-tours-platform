<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locations;

use App\Domain\Catalog\Enums\LocationType;
use App\Domain\Catalog\Models\Location;
use App\Filament\Resources\Locations\Pages\ManageLocations;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/** Airports, railway stations, cities, hotels, venues and popular destinations. */
class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->options(LocationType::options())->required(),
            TextInput::make('name')->required()->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
            TextInput::make('slug')->required()->unique(ignoreRecord: true),
            TextInput::make('code')->label('Code (for example EDI)')->maxLength(8),
            TextInput::make('address')->columnSpanFull(),
            TextInput::make('postcode')->maxLength(16),
            Select::make('zone_id')->label('Fare zone')->relationship('zone', 'name')->searchable()->preload()
                ->helperText('A hotel in a zone gets that zone\'s fixed fares.'),
            TextInput::make('latitude')->numeric()->required(),
            TextInput::make('longitude')->numeric()->required(),
            TextInput::make('free_waiting_minutes')->label('Free waiting (minutes)')->numeric()->minValue(0)
                ->helperText('Leave empty to use the default from Settings.'),
            Textarea::make('meeting_point')->label('Where the driver meets passengers')->rows(2)->columnSpanFull(),
            Toggle::make('is_active')->label('Active')->default(true),
            Toggle::make('show_on_website')->label('Show on website')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['zone']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold')->description(fn (Location $r): ?string => $r->code),
                TextColumn::make('type')->badge(),
                TextColumn::make('zone.name')->label('Zone')->placeholder('-'),
                TextColumn::make('postcode')->toggleable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([SelectFilter::make('type')->options(LocationType::options())])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageLocations::route('/')];
    }
}
