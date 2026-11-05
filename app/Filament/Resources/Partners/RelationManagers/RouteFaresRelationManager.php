<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\RelationManagers;

use App\Domain\Catalog\Models\RouteFare;
use App\Domain\Partner\Enums\PartnerRateType;
use App\Domain\Partner\Models\Partner;
use App\Domain\Partner\Models\PartnerRouteFare;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Support\Fields;
use App\Filament\Support\RouteOptions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/** Partner-only fixed fares per route and car type. Used when the partner is on "fixed fares". */
class RouteFaresRelationManager extends RelationManager
{
    protected static string $relationship = 'routeFares';

    protected static ?string $title = 'Partner fares';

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
        return $schema->columns(3)->components([
            Select::make('route_id')->label('Route')->options(fn (): array => RouteOptions::all())->searchable()->required()->live()->columnSpan(3),
            Select::make('vehicle_type_id')->label('Car type')->relationship('vehicleType', 'name')->required()->live()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('partner_id', $this->getOwnerRecord()->getKey())->where('route_id', $get('route_id'))),
            Fields::money('fare_pence', 'Partner fare')->required()
                ->helperText(function (Get $get): ?string {
                    $public = RouteFare::query()->where('route_id', $get('route_id'))->where('vehicle_type_id', $get('vehicle_type_id'))->value('one_way_pence');

                    return $public !== null ? 'Public fare: £'.number_format($public / 100, 2) : null;
                }),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['route.pickupLocation', 'route.pickupZone', 'route.dropoffLocation', 'route.dropoffZone', 'vehicleType']))
            ->description(fn (): ?string => $this->getOwnerRecord() instanceof Partner && $this->getOwnerRecord()->rate_type !== PartnerRateType::FixedFares
                ? 'These fares only apply when the partner\'s customer pricing is set to "Fixed fares".'
                : null)
            ->columns([
                TextColumn::make('route')->state(fn (PartnerRouteFare $r): string => $r->route ? $r->route->pickupLabel().' → '.$r->route->dropoffLabel() : '-'),
                TextColumn::make('vehicleType.name')->label('Car type')->badge()->color('gray'),
                Fields::moneyColumn('fare_pence', 'Fare'),
            ])
            ->headerActions([CreateAction::make()->label('Add fare')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
