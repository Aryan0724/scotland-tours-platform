<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoCodes;

use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Models\PromoCode;
use App\Filament\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Promo codes such as WELCOME10 (admin guide section 11). */
class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?string $navigationLabel = 'Discounts and promo codes';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->required()->maxLength(48)->unique(ignoreRecord: true)->extraInputAttributes(['style' => 'text-transform:uppercase']),
            TextInput::make('description')->placeholder('Welcome offer for first bookings'),
            Radio::make('kind')
                ->options([AdjustmentKind::Percent->value => 'Percentage off', AdjustmentKind::Fixed->value => 'Fixed amount off'])
                ->default(AdjustmentKind::Percent->value)
                ->inline()
                ->live()
                ->required(),
            TextInput::make('value')
                ->label(fn (Get $get): string => $get('kind') === AdjustmentKind::Fixed->value ? 'Amount off' : 'Percentage off')
                ->prefix(fn (Get $get): ?string => $get('kind') === AdjustmentKind::Fixed->value ? '£' : null)
                ->suffix(fn (Get $get): ?string => $get('kind') === AdjustmentKind::Fixed->value ? null : '%')
                ->numeric()
                ->minValue(0)
                ->required()
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : rtrim(rtrim(number_format(((int) $state) / 100, 2, '.', ''), '0'), '.'))
                ->dehydrateStateUsing(fn ($state): int => (int) round(((float) $state) * 100)),
            DateTimePicker::make('starts_at')->label('Valid for travel from')->seconds(false),
            DateTimePicker::make('ends_at')->label('Valid for travel until')->seconds(false)->after('starts_at'),
            TextInput::make('usage_limit')->label('Usage limit')->numeric()->minValue(1)->placeholder('Unlimited'),
            Fields::money('minimum_fare_pence', 'Minimum fare')->default(0),
            Select::make('vehicle_type_ids')->label('Only these cars')->multiple()->options(fn (): array => VehicleType::query()->pluck('name', 'id')->all())->placeholder('All cars'),
            Select::make('route_ids')->label('Only these routes')->multiple()->searchable()->options(fn (): array => TransferRoute::query()->orderBy('name')->pluck('name', 'id')->all())->placeholder('All journeys'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->weight('semibold')->copyable()->description(fn (PromoCode $r): ?string => $r->description),
                TextColumn::make('discount')->state(fn (PromoCode $r): string => Fields::adjustmentLabel($r->kind->value, $r->value).' off'),
                TextColumn::make('times_used')->label('Used')->state(fn (PromoCode $r): string => $r->times_used.($r->usage_limit ? " of {$r->usage_limit}" : ''))->sortable(),
                TextColumn::make('ends_at')->label('Until')->date('j M Y')->placeholder('No end date'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromoCodes::route('/')];
    }
}
