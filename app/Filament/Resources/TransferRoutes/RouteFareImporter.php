<?php

declare(strict_types=1);

namespace App\Filament\Resources\TransferRoutes;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\RouteFare;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Catalog\Models\Zone;
use App\Domain\Pricing\Engine\Money;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Imports routes and fares from a CSV (admin guide section 3, "Saving time").
 * One row per route and car: pickup, dropoff, vehicle, one_way, return (optional), miles, minutes.
 * Pickup and dropoff are a place or zone name or slug. Existing fares are updated.
 */
final class RouteFareImporter extends Importer
{
    protected static ?string $model = RouteFare::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('pickup')->label('Pick-up (place or zone)')->requiredMapping()->rules(['required'])->fillRecordUsing(fn () => null),
            ImportColumn::make('dropoff')->label('Drop-off (place or zone)')->requiredMapping()->rules(['required'])->fillRecordUsing(fn () => null),
            ImportColumn::make('vehicle')->label('Car (name or code)')->requiredMapping()->rules(['required'])->fillRecordUsing(fn () => null),
            ImportColumn::make('one_way')->label('One-way fare (£)')->requiredMapping()->numeric()->rules(['required', 'numeric', 'min:0'])->fillRecordUsing(fn () => null),
            ImportColumn::make('return')->label('Return leg (£)')->numeric()->rules(['nullable', 'numeric', 'min:0'])->fillRecordUsing(fn () => null),
            ImportColumn::make('miles')->numeric()->rules(['nullable', 'numeric'])->fillRecordUsing(fn () => null),
            ImportColumn::make('minutes')->integer()->rules(['nullable', 'integer'])->fillRecordUsing(fn () => null),
        ];
    }

    public function resolveRecord(): RouteFare
    {
        [$pickupLocation, $pickupZone] = $this->end((string) $this->data['pickup']);
        [$dropoffLocation, $dropoffZone] = $this->end((string) $this->data['dropoff']);

        $vehicle = VehicleType::query()->where('code', Str::slug((string) $this->data['vehicle'], '_'))->orWhere('name', $this->data['vehicle'])->first()
            ?? throw new RowImportFailedException("Unknown car type: {$this->data['vehicle']}");

        $route = TransferRoute::query()->firstOrCreate(
            [
                'pickup_location_id' => $pickupLocation?->id,
                'pickup_zone_id' => $pickupZone?->id,
                'dropoff_location_id' => $dropoffLocation?->id,
                'dropoff_zone_id' => $dropoffZone?->id,
            ],
            [
                'name' => ($pickupLocation?->name ?? $pickupZone?->name).' to '.($dropoffLocation?->name ?? $dropoffZone?->name),
                'slug' => Str::slug(($pickupLocation?->name ?? $pickupZone?->name).' to '.($dropoffLocation?->name ?? $dropoffZone?->name)).'-'.Str::lower(Str::random(4)),
                'miles' => $this->data['miles'] ?? null,
                'minutes' => $this->data['minutes'] ?? null,
            ],
        );

        $fare = RouteFare::query()->firstOrNew(['route_id' => $route->id, 'vehicle_type_id' => $vehicle->id]);
        $fare->one_way_pence = Money::pounds($this->data['one_way'])->pence;
        $fare->return_pence = filled($this->data['return'] ?? null) ? Money::pounds($this->data['return'])->pence : null;

        return $fare;
    }

    /** @return array{0: ?Location, 1: ?Zone} */
    private function end(string $value): array
    {
        $location = Location::query()->where('slug', Str::slug($value))->orWhere('name', $value)->orWhere('code', strtoupper($value))->first();
        if ($location !== null) {
            return [$location, null];
        }

        $zone = Zone::query()->where('slug', Str::slug($value))->orWhere('name', $value)->first();
        if ($zone !== null) {
            return [null, $zone];
        }

        throw new RowImportFailedException("Unknown place or zone: {$value}");
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Imported '.Number::format($import->successful_rows).' '.str('fare')->plural($import->successful_rows).'.';
        if (($failed = $import->getFailedRowsCount()) > 0) {
            $body .= ' '.Number::format($failed).' '.str('row')->plural($failed).' failed; download the list to fix them.';
        }

        return $body;
    }
}
