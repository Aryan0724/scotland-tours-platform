<?php

declare(strict_types=1);

namespace App\Domain\Operations\Support;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Operations\Events\DriverPresenceUpdated;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Where each driver is and what they are doing, for the operations centre.
 *
 * The driver app sends its position every few seconds. The latest one per driver is kept
 * in Redis (fast, no database writes for every ping) for 12 hours, and each update is
 * pushed to the map over Reverb. Only plain arrays are cached.
 */
final class DriverPresence
{
    public const AVAILABILITY = ['available', 'break', 'offline'];

    private const INDEX = 'ops:drivers';

    private const TTL_SECONDS = 12 * 3600;

    /**
     * @param  array{latitude: float|int|string, longitude: float|int|string, heading?: mixed, speed?: mixed, accuracy?: mixed, availability?: ?string}  $ping
     * @return array<string, mixed>
     */
    public function update(Driver $driver, array $ping): array
    {
        $previous = $this->get($driver->id);
        $availability = in_array($ping['availability'] ?? null, self::AVAILABILITY, true)
            ? (string) $ping['availability']
            : (string) ($previous['availability'] ?? 'available');

        $position = [
            'lat' => round((float) $ping['latitude'], 6),
            'lng' => round((float) $ping['longitude'], 6),
            'heading' => isset($ping['heading']) ? (int) round((float) $ping['heading']) : null,
            'speed_mph' => isset($ping['speed']) ? (int) round(((float) $ping['speed']) * 2.23694) : null, // app sends m/s
            'accuracy_m' => isset($ping['accuracy']) ? (int) round((float) $ping['accuracy']) : null,
            'at' => now()->toIso8601String(),
        ];

        return $this->store($driver, $position, $availability);
    }

    /** The driver's job changed (accepted, on the way, completed...): refresh their status on the map. */
    public function refresh(Driver $driver): void
    {
        $previous = $this->get($driver->id);
        if ($previous === null) {
            return; // not using the app; nothing on the map to update
        }

        $this->store($driver, $previous['position'] ?? null, (string) ($previous['availability'] ?? 'available'));
    }

    /** @return array<string, mixed>|null */
    public function get(int $driverId): ?array
    {
        $value = $this->cache()->get($this->key($driverId));

        return is_array($value) ? $value : null;
    }

    /** @return array<int, array<string, mixed>> keyed by driver id */
    public function all(): array
    {
        $ids = $this->cache()->get(self::INDEX, []);
        $all = [];
        foreach (is_array($ids) ? array_keys($ids) : [] as $id) {
            $snapshot = $this->get((int) $id);
            if ($snapshot !== null) {
                $all[(int) $id] = $snapshot;
            }
        }

        return $all;
    }

    /** @param array<string, mixed> $snapshot */
    public function isStale(array $snapshot): bool
    {
        $at = $snapshot['position']['at'] ?? null;

        return $at === null || now()->diffInSeconds($at, absolute: true) > config('scotland.operations.stale_after_seconds', 180);
    }

    /**
     * @param  array<string, mixed>|null  $position
     * @return array<string, mixed>
     */
    private function store(Driver $driver, ?array $position, string $availability): array
    {
        $driver->loadMissing('vehicle');
        $job = $this->currentJob($driver);

        $snapshot = [
            'driver_id' => $driver->id,
            'name' => $driver->name,
            'phone' => $driver->phone,
            'vehicle' => $driver->vehicle ? trim("{$driver->vehicle->registration} · {$driver->vehicle->make} {$driver->vehicle->model}") : null,
            'availability' => $availability,
            'state' => $this->state($availability, $job),
            'position' => $position,
            'job' => $job,
            'updated_at' => now()->toIso8601String(),
        ];

        $cache = $this->cache();
        $cache->put($this->key($driver->id), $snapshot, self::TTL_SECONDS);
        $addToIndex = function () use ($cache, $driver): void {
            $ids = $cache->get(self::INDEX, []);
            $ids = is_array($ids) ? $ids : [];
            $ids[$driver->id] = time();
            $cache->put(self::INDEX, $ids, self::TTL_SECONDS);
        };
        $store = $cache->getStore();
        $store instanceof LockProvider ? $store->lock(self::INDEX.':lock', 5)->block(2, $addToIndex) : $addToIndex();

        try {
            event(new DriverPresenceUpdated($snapshot));
        } catch (Throwable $e) {
            report($e); // the map falls back to polling; never fail the driver app over it
        }

        return $snapshot;
    }

    /** @return array<string, mixed>|null */
    private function currentJob(Driver $driver): ?array
    {
        $live = [BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress];

        $job = Booking::query()->where('driver_id', $driver->id)->whereIn('status', $live)->orderBy('pickup_at')->first()
            ?? Booking::query()->where('driver_id', $driver->id)
                ->whereIn('status', [BookingStatus::Assigned, BookingStatus::Accepted])
                ->whereBetween('pickup_at', [now()->subHours(2), now()->endOfDay()])
                ->orderBy('pickup_at')->first();

        if ($job === null) {
            return null;
        }

        return [
            'id' => $job->id,
            'reference' => $job->reference,
            'status' => $job->status->value,
            'status_label' => $job->status->getLabel(),
            'pickup_at' => $job->pickup_at->timezone(config('app.timezone'))->format('H:i'),
            'pickup' => $job->pickup_address,
            'dropoff' => $job->dropoff_address,
            'live' => in_array($job->status, $live, true),
        ];
    }

    /** @param array<string, mixed>|null $job */
    private function state(string $availability, ?array $job): string
    {
        if ($job !== null && $job['live']) {
            return 'on_job';
        }

        return match ($availability) {
            'break' => 'break',
            'offline' => 'offline',
            default => $job !== null ? 'next_job' : 'available',
        };
    }

    private function key(int $driverId): string
    {
        return "ops:driver:{$driverId}";
    }

    private function cache(): Repository
    {
        /** @var Repository $cache */
        $cache = Cache::store(config('scotland.operations.presence_store'));

        return $cache;
    }
}
