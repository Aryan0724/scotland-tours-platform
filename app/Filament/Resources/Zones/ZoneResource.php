<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones;

use App\Domain\Catalog\Models\Zone;
use App\Filament\Resources\Zones\Pages\ManageZones;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/** A zone is a group of addresses that share one fare, for example "Edinburgh City Centre". */
class ZoneResource extends Resource
{
    protected static ?string $model = Zone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
            TextInput::make('slug')->required()->unique(ignoreRecord: true),
            TagsInput::make('postcode_prefixes')
                ->label('Postcode areas')
                ->placeholder('EH1, EH2, EH3')
                ->helperText('Addresses whose postcode starts with one of these are in the zone. Checked first.')
                ->columnSpanFull(),
            TextInput::make('latitude')->label('Centre latitude')->numeric(),
            TextInput::make('longitude')->label('Centre longitude')->numeric(),
            TextInput::make('radius_metres')->label('Radius (metres)')->numeric()->minValue(100)
                ->helperText('Used when the postcode is not known.'),
            Toggle::make('is_active')->label('Active')->default(true),
            Textarea::make('description')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold'),
                TextColumn::make('postcode_prefixes')->label('Postcodes')->badge()->limitList(6),
                TextColumn::make('radius_metres')->label('Radius')->suffix(' m')->placeholder('-'),
                TextColumn::make('locations_count')->counts('locations')->label('Places'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageZones::route('/')];
    }
}
