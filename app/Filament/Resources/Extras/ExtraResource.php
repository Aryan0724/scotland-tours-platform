<?php

declare(strict_types=1);

namespace App\Filament\Resources\Extras;

use App\Domain\Pricing\Models\Extra;
use App\Filament\Resources\Extras\Pages\ManageExtras;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Child seats, meet and greet, extra luggage, waiting packages (admin guide section 11). */
class ExtraResource extends Resource
{
    protected static ?string $model = Extra::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required(),
            TextInput::make('code')->required()->alphaDash()->unique(ignoreRecord: true)->helperText('Used by the website and apps. Do not change once live.'),
            Fields::money('price_pence', 'Price')->required(),
            TextInput::make('max_quantity')->label('Most per booking')->numeric()->minValue(1)->default(3)->required(),
            TextInput::make('description')->columnSpanFull(),
            Toggle::make('per_leg')->label('Charge on each leg of a return')->default(true),
            Toggle::make('airport_pickup_only')->label('Only offered on airport pick-ups'),
            Toggle::make('free_on_airport_pickup')->label('Free on airport pick-ups'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->weight('semibold')->description(fn (Extra $r): string => $r->code),
                Fields::moneyColumn('price_pence', 'Price'),
                TextColumn::make('max_quantity')->label('Max'),
                IconColumn::make('per_leg')->label('Per leg')->boolean(),
                IconColumn::make('free_on_airport_pickup')->label('Free at airport')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExtras::route('/')];
    }
}
