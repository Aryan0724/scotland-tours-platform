<?php

declare(strict_types=1);

namespace App\Filament\Resources\TransferRoutes;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\RouteFare;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Catalog\Models\Zone;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Resources\TransferRoutes\Pages\CreateTransferRoute;
use App\Filament\Resources\TransferRoutes\Pages\EditTransferRoute;
use App\Filament\Resources\TransferRoutes\Pages\ListTransferRoutes;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

/** Fixed-fare routes (admin guide section 3): a set price per vehicle for a pickup and drop-off pair. */
class TransferRouteResource extends Resource
{
    protected static ?string $model = TransferRoute::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pricing;

    protected static ?string $navigationLabel = 'Routes and fixed fares';

    protected static ?string $modelLabel = 'route';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Route')->columns(2)->columnSpanFull()->schema([
                ...self::end('pickup', 'Pick-up'),
                ...self::end('dropoff', 'Drop-off'),
                TextInput::make('name')->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                TextInput::make('miles')->numeric()->minValue(0)->helperText('From Google Maps; you can edit it.'),
                TextInput::make('minutes')->label('Typical minutes')->numeric()->minValue(0),
                Toggle::make('bidirectional')->label('Same fare in both directions')->default(true),
                Toggle::make('is_active')->label('Active')->default(true),
                Toggle::make('show_on_website')->label('Show on website')->default(true),
            ]),
            Section::make('Fares')->columnSpanFull()->schema([
                Repeater::make('fares')
                    ->relationship()
                    ->schema([
                        Select::make('vehicle_type_id')->label('Car')->options(fn (): array => VehicleType::query()->orderBy('sort_order')->pluck('name', 'id')->all())->required()->distinct(),
                        Fields::money('one_way_pence', 'One way')->required(),
                        Fields::money('return_pence', 'Return leg price')->helperText('Leave empty to use the return discount from Settings.'),
                    ])
                    ->columns(3)
                    ->defaultItems(0)
                    ->addActionLabel('Add a fare'),
            ]),
        ]);
    }

    /** @return list<Component> */
    private static function end(string $end, string $label): array
    {
        return [
            Select::make("{$end}_location_id")
                ->label("{$label}: place")
                ->options(fn (): array => Location::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->live()
                ->required(fn (Get $get): bool => ! $get("{$end}_zone_id"))
                ->disabled(fn (Get $get): bool => (bool) $get("{$end}_zone_id")),
            Select::make("{$end}_zone_id")
                ->label("{$label}: or zone")
                ->options(fn (): array => Zone::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->live()
                ->required(fn (Get $get): bool => ! $get("{$end}_location_id"))
                ->disabled(fn (Get $get): bool => (bool) $get("{$end}_location_id")),
        ];
    }

    public static function table(Table $table): Table
    {
        $vehicleTypes = VehicleType::query()->orderBy('sort_order')->get();

        $fareColumns = $vehicleTypes->map(fn (VehicleType $type) => TextColumn::make("fare_{$type->id}")
            ->label($type->name)
            ->alignEnd()
            ->state(fn (TransferRoute $r): ?string => ($fare = $r->fares->firstWhere('vehicle_type_id', $type->id)) ? Money::pence($fare->one_way_pence)->format() : null)
            ->placeholder('-'))->all();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['fares', 'pickupLocation', 'pickupZone', 'dropoffLocation', 'dropoffZone']))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold')
                    ->description(fn (TransferRoute $r): string => trim(($r->miles ? "{$r->miles} miles" : '').($r->minutes ? " · {$r->minutes} min" : '').($r->bidirectional ? ' · both ways' : ''))),
                ...$fareColumns,
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('show_on_website')->label('Website')->boolean()->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reverse')
                    ->label('Copy as reverse')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->authorize('create', TransferRoute::class)
                    ->requiresConfirmation()
                    ->modalDescription('Creates the opposite route (for example Glasgow to Edinburgh) with the same fares, switched off so you can check it first.')
                    ->action(function (TransferRoute $record): void {
                        $copy = DB::transaction(function () use ($record): TransferRoute {
                            $copy = $record->replicate();
                            $copy->fill([
                                'pickup_location_id' => $record->dropoff_location_id,
                                'pickup_zone_id' => $record->dropoff_zone_id,
                                'dropoff_location_id' => $record->pickup_location_id,
                                'dropoff_zone_id' => $record->pickup_zone_id,
                                'name' => $record->dropoffLabel().' to '.$record->pickupLabel(),
                                'slug' => Str::slug($record->dropoffLabel().' to '.$record->pickupLabel()).'-'.Str::lower(Str::random(4)),
                                'bidirectional' => false,
                                'is_active' => false,
                            ])->save();
                            $record->fares->each(fn (RouteFare $fare) => $copy->fares()->create($fare->only(['vehicle_type_id', 'one_way_pence', 'return_pence'])));

                            return $copy;
                        });

                        Notification::make()->success()->title("Created {$copy->name}")->body('It is switched off until you check and activate it.')->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('adjustFares')
                        ->label('Change fares by a percentage')
                        ->icon(Heroicon::OutlinedBolt)
                        ->authorize('create', TransferRoute::class)
                        ->schema([
                            TextInput::make('percent')->label('Change by')->suffix('%')->numeric()->required()->helperText('For example 5 to raise fares by 5%, or -10 to lower them.'),
                            Select::make('vehicle_type_ids')->label('Only these cars')->multiple()->options($vehicleTypes->pluck('name', 'id')->all())->placeholder('All cars'),
                            Select::make('round_to')->label('Round to')->options([1 => 'Nearest penny', 100 => 'Nearest pound', 500 => 'Nearest £5'])->default(100),
                        ])
                        ->requiresConfirmation()
                        ->modalDescription('New bookings use the new fares. Bookings already made keep their price.')
                        ->action(function (Collection $records, array $data): void {
                            $factor = 1 + ((float) $data['percent'] / 100);
                            $round = max(1, (int) $data['round_to']);
                            $count = 0;

                            DB::transaction(function () use ($records, $data, $factor, $round, &$count): void {
                                RouteFare::query()
                                    ->whereIn('route_id', $records->modelKeys())
                                    ->when($data['vehicle_type_ids'] ?? [], fn ($q, $ids) => $q->whereIn('vehicle_type_id', $ids))
                                    ->each(function (RouteFare $fare) use ($factor, $round, &$count): void {
                                        $fare->update([
                                            'one_way_pence' => (int) (round($fare->one_way_pence * $factor / $round) * $round),
                                            'return_pence' => $fare->return_pence === null ? null : (int) (round($fare->return_pence * $factor / $round) * $round),
                                        ]);
                                        $count++;
                                    });
                            });

                            Notification::make()->success()->title("Updated {$count} fares")->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransferRoutes::route('/'),
            'create' => CreateTransferRoute::route('/create'),
            'edit' => EditTransferRoute::route('/{record}/edit'),
        ];
    }
}
