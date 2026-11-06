<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Operations\Support\DriverPresence;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Live map of every active driver (OpenStreetMap + Leaflet): where they are, whether they
 * are free, on a job or on a break, and the job they are doing. Positions come from the
 * driver app, are kept in Redis and pushed here over Reverb; the page also re-reads
 * everything every 20 seconds, so it keeps working if the WebSocket drops.
 */
class OperationsCentre extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeEuropeAfrica;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Bookings;

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Operations centre';

    protected static ?string $slug = 'operations';

    protected string $view = 'filament.pages.operations-centre';

    protected Width|string|null $maxContentWidth = Width::Full;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(Permission::BookingsAssignDriver);
    }

    /**
     * Every active driver, with their last position and status if they use the app.
     *
     * @return list<array<string, mixed>>
     */
    public function snapshot(): array
    {
        $presence = app(DriverPresence::class);
        $live = $presence->all();

        $drivers = Driver::query()->with('vehicle')->where('status', DriverStatus::Active)->orderBy('first_name')->get();
        $jobs = Booking::query()
            ->whereIn('driver_id', $drivers->modelKeys())
            ->whereIn('status', [BookingStatus::Assigned, BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress])
            ->whereBetween('pickup_at', [now()->subHours(6), now()->endOfDay()])
            ->orderBy('pickup_at')
            ->get()
            ->groupBy('driver_id');

        return $drivers->map(function (Driver $driver) use ($live, $presence, $jobs): array {
            $snapshot = $live[$driver->id] ?? null;
            $todays = $jobs->get($driver->id, collect());

            return [
                'driver_id' => $driver->id,
                'name' => $driver->name,
                'phone' => $driver->phone,
                'vehicle' => $driver->vehicle?->registration,
                'availability' => $snapshot['availability'] ?? null,
                'state' => $snapshot === null ? 'no_app' : ($presence->isStale($snapshot) ? 'no_signal' : $snapshot['state']),
                'position' => $snapshot['position'] ?? null,
                'job' => $snapshot['job'] ?? null,
                'jobs_today' => $todays->count(),
                'url' => DriverResource::getUrl('view', ['record' => $driver]),
                'job_url' => isset($snapshot['job']['id']) ? BookingResource::getUrl('view', ['record' => $snapshot['job']['id']]) : null,
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    public function echoConfig(): array
    {
        $key = config('broadcasting.connections.reverb.key');
        if (config('broadcasting.default') !== 'reverb' || blank($key)) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'key' => $key,
            'host' => config('scotland.operations.ws_host'),
            'port' => config('scotland.operations.ws_port') ? (int) config('scotland.operations.ws_port') : null,
        ];
    }
}
