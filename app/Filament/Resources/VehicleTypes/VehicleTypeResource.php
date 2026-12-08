<?php

declare(strict_types=1);

namespace App\Filament\Resources\VehicleTypes;

use App\Domain\Catalog\Models\VehicleType;
use App\Filament\Resources\VehicleTypes\Pages\ManageVehicleTypes;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Vehicle types shown on the booking page (Saloon, Executive, MPV, Minibus) and their distance and hourly rates. */
class VehicleTypeResource extends Resource
{
    protected static ?string $model = VehicleType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?string $navigationLabel = 'Vehicle types and rates';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Vehicle type')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(64),
                TextInput::make('code')->required()->alphaDash()->maxLength(32)->unique(ignoreRecord: true),
                TextInput::make('example_models')->label('Example models')->placeholder('Mercedes-Benz E-Class or similar')->columnSpanFull(),
                TextInput::make('passengers')->numeric()->minValue(1)->maxValue(16)->required(),
                TextInput::make('luggage')->label('Large cases')->numeric()->minValue(0)->maxValue(16)->required(),
                TextInput::make('sort_order')->label('Order on booking page')->numeric()->default(0),
                Toggle::make('is_bookable')->label('Shown on the booking page')->default(true),
                Textarea::make('description')->rows(2)->columnSpanFull(),
                FileUpload::make('image_path')
                    ->label('Vehicle photo')
                    ->image()
                    ->disk('public')
                    ->directory('vehicle-types')
                    ->imageEditor()
                    ->maxSize(4096)
                    ->helperText('Shown on the booking page and fleet sections across the website.')
                    ->columnSpanFull(),
            ]),
            Section::make('Rates')
                ->description('Used when a journey has no fixed route fare. New bookings use new rates; existing bookings keep their price.')
                ->relationship('rate')
                ->columns(2)
                ->schema([
                    Fields::money('per_mile_pence', 'Per mile')->required(),
                    Fields::money('minimum_fare_pence', 'Minimum fare')->required(),
                    Fields::money('starting_fee_pence', 'Starting fee')->default(0),
                    Fields::money('per_hour_pence', 'Hourly hire, per hour'),
                    TextInput::make('minimum_hours')->label('Minimum hours')->numeric()->minValue(1)->default(3),
                    Fields::money('full_day_pence', 'Full day price'),
                    TextInput::make('full_day_hours')->label('Hours in a full day')->numeric()->minValue(1)->default(8),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('')
                    ->disk('public')
                    ->imageWidth(56)
                    ->imageHeight(38)
                    ->defaultImageUrl(fn (VehicleType $record): ?string => $record->imageUrl()),
                TextColumn::make('name')->weight('semibold')->description(fn (VehicleType $r): ?string => $r->example_models),
                TextColumn::make('passengers')->label('Seats'),
                TextColumn::make('luggage')->label('Cases'),
                Fields::moneyColumn('rate.per_mile_pence', 'Per mile'),
                Fields::moneyColumn('rate.minimum_fare_pence', 'Minimum'),
                Fields::moneyColumn('rate.per_hour_pence', 'Per hour'),
                IconColumn::make('is_bookable')->label('On website')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVehicleTypes::route('/')];
    }
}
