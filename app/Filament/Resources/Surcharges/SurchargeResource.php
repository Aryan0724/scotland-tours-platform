<?php

declare(strict_types=1);

namespace App\Filament\Resources\Surcharges;

use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Models\Surcharge;
use App\Filament\Resources\Surcharges\Pages\ManageSurcharges;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Night, early morning, peak, bank holiday and event surcharges (admin guide section 4). */
class SurchargeResource extends Resource
{
    protected static ?string $model = Surcharge::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->placeholder('Night, Hogmanay, The Open...'),
            Radio::make('kind')
                ->options([AdjustmentKind::Percent->value => 'Percentage of the fare', AdjustmentKind::Fixed->value => 'Fixed amount'])
                ->default(AdjustmentKind::Percent->value)
                ->inline()
                ->live()
                ->required(),
            TextInput::make('value')
                ->label(fn (Get $get): string => $get('kind') === AdjustmentKind::Fixed->value ? 'Surcharge amount' : 'Surcharge percentage')
                ->prefix(fn (Get $get): ?string => $get('kind') === AdjustmentKind::Fixed->value ? '£' : null)
                ->suffix(fn (Get $get): ?string => $get('kind') === AdjustmentKind::Fixed->value ? null : '%')
                ->numeric()
                ->minValue(0)
                ->step(0.01)
                ->required()
                // Both percent (basis points) and pounds (pence) are stored as the typed number x 100.
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : rtrim(rtrim(number_format(((int) $state) / 100, 2, '.', ''), '0'), '.'))
                ->dehydrateStateUsing(fn ($state): int => (int) round(((float) $state) * 100)),
            Toggle::make('stackable')
                ->label('Adds on top of other surcharges')
                ->helperText('Off: only the largest surcharge applies (night and Hogmanay don\'t add up). On: added on top, for example an event-day fee.'),
            Toggle::make('is_active')->label('Active')->default(true),

            Section::make('When it applies')
                ->description('Every condition you set must match. Leave a condition empty to ignore it.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TimePicker::make('start_time')->label('From time')->seconds(false),
                    TimePicker::make('end_time')->label('Until time')->seconds(false)->helperText('Can cross midnight, for example 23:00 to 06:00.'),
                    CheckboxList::make('days_of_week')->label('Days')->options([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'])->columns(7)->columnSpanFull(),
                    DatePicker::make('start_date')->label('From date'),
                    DatePicker::make('end_date')->label('Until date')->afterOrEqual('start_date'),
                    Repeater::make('dates')
                        ->label('Specific dates (bank holidays, events)')
                        ->simple(DatePicker::make('date')->required())
                        ->defaultItems(0)
                        ->columnSpanFull(),
                    Select::make('vehicle_type_ids')->label('Only these cars')->multiple()->options(fn (): array => VehicleType::query()->pluck('name', 'id')->all())->placeholder('All cars')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('semibold'),
                TextColumn::make('amount')->state(fn (Surcharge $r): string => Fields::adjustmentLabel($r->kind->value, $r->value)),
                TextColumn::make('when')->state(fn (Surcharge $r): string => collect([
                    $r->start_time && $r->end_time ? substr($r->start_time, 0, 5).'–'.substr($r->end_time, 0, 5) : null,
                    $r->start_date ? $r->start_date->format('j M Y').' to '.($r->end_date?->format('j M Y') ?? '…') : null,
                    $r->dates ? count($r->dates).' dates' : null,
                    $r->days_of_week ? 'Days '.implode(',', $r->days_of_week) : null,
                ])->filter()->implode(' · ') ?: 'Always'),
                IconColumn::make('stackable')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSurcharges::route('/')];
    }
}
