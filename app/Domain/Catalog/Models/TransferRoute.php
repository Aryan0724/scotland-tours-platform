<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A fixed-fare route between a pickup and a drop-off. Each end is either a location
 * (an airport, a hotel) or a zone (a group of addresses sharing one fare).
 */
class TransferRoute extends Model
{
    use HasFactory, LogsChanges, SoftDeletes;

    protected $table = 'routes';

    /** @var list<string> */
    protected $fillable = [
        'pickup_location_id',
        'pickup_zone_id',
        'dropoff_location_id',
        'dropoff_zone_id',
        'name',
        'slug',
        'miles',
        'minutes',
        'bidirectional',
        'is_active',
        'show_on_website',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'miles' => 'float',
            'minutes' => 'integer',
            'bidirectional' => 'boolean',
            'is_active' => 'boolean',
            'show_on_website' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'pickup_location_id');
    }

    /** @return BelongsTo<Zone, $this> */
    public function pickupZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'pickup_zone_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function dropoffLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'dropoff_location_id');
    }

    /** @return BelongsTo<Zone, $this> */
    public function dropoffZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'dropoff_zone_id');
    }

    /** @return HasMany<RouteFare, $this> */
    public function fares(): HasMany
    {
        return $this->hasMany(RouteFare::class, 'route_id');
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function pickupKey(): string
    {
        return $this->pickup_location_id !== null ? 'location:'.$this->pickup_location_id : 'zone:'.$this->pickup_zone_id;
    }

    public function dropoffKey(): string
    {
        return $this->dropoff_location_id !== null ? 'location:'.$this->dropoff_location_id : 'zone:'.$this->dropoff_zone_id;
    }

    public function pickupLabel(): string
    {
        return $this->pickupLocation?->name ?? $this->pickupZone?->name ?? '';
    }

    public function dropoffLabel(): string
    {
        return $this->dropoffLocation?->name ?? $this->dropoffZone?->name ?? '';
    }
}
