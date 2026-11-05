<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\RelationManagers;

use App\Domain\Partner\Models\PartnerCommissionRule;
use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Engine\ServiceType;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Support\Fields;
use App\Filament\Support\RouteOptions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Commission paid to the partner per completed booking. The most specific rule wins:
 * route and service, then route, then service, then the general rule.
 */
class CommissionRulesRelationManager extends RelationManager
{
    protected static string $relationship = 'commissionRules';

    protected static ?string $title = 'Commission';

    /** Shown on the record's view page, where Filament makes relation tabs read-only by default. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return PartnerResource::canManageTerms();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('route_id')->label('Route')->options(fn (): array => RouteOptions::all())->searchable()->placeholder('Any route'),
            Select::make('service_type')->label('Service')->options(collect(ServiceType::cases())->mapWithKeys(fn (ServiceType $s): array => [$s->value => ucfirst($s->value)])->all())->placeholder('Any service'),
            ToggleButtons::make('kind')->options([AdjustmentKind::Percent->value => 'Percentage', AdjustmentKind::Fixed->value => 'Fixed amount'])
                ->default(AdjustmentKind::Percent->value)->inline()->live()->required(),
            TextInput::make('value')
                ->label('Commission')
                ->prefix(fn (Get $get): ?string => self::isFixed($get('kind')) ? '£' : null)
                ->suffix(fn (Get $get): ?string => self::isFixed($get('kind')) ? null : '%')
                ->numeric()->minValue(0)->step(0.01)->required()
                // Basis points and pence are both stored as the typed number x 100.
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : number_format(((int) $state) / 100, 2, '.', ''))
                ->dehydrateStateUsing(fn ($state): int => (int) round(((float) $state) * 100))
                ->rule(fn (Get $get): ?string => self::isFixed($get('kind')) ? null : 'max:100'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['route.pickupLocation', 'route.pickupZone', 'route.dropoffLocation', 'route.dropoffZone']))
            ->columns([
                TextColumn::make('route')->state(fn (PartnerCommissionRule $r): string => $r->route ? $r->route->pickupLabel().' → '.$r->route->dropoffLabel() : 'Any route'),
                TextColumn::make('service_type')->label('Service')->formatStateUsing(fn (?string $state): string => $state ? ucfirst($state) : 'Any')->placeholder('Any'),
                TextColumn::make('value')->label('Commission')->state(fn (PartnerCommissionRule $r): string => Fields::adjustmentLabel($r->kind->value, $r->value)),
            ])
            ->headerActions([CreateAction::make()->label('Add rule')])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('No commission')
            ->emptyStateDescription('Without a rule the partner earns no commission. The default rate is in Settings › Partners.');
    }

    private static function isFixed(mixed $kind): bool
    {
        return $kind === AdjustmentKind::Fixed || $kind === AdjustmentKind::Fixed->value;
    }
}
