<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Models;

use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Engine\Rules\PromoRule;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PromoCode extends Model
{
    use HasFactory, LogsChanges, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'code',
        'description',
        'kind',
        'value',
        'starts_at',
        'ends_at',
        'usage_limit',
        'times_used',
        'minimum_fare_pence',
        'vehicle_type_ids',
        'route_ids',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => AdjustmentKind::class,
            'value' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'usage_limit' => 'integer',
            'times_used' => 'integer',
            'minimum_fare_pence' => 'integer',
            'vehicle_type_ids' => 'array',
            'route_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $promo): void {
            $promo->code = strtoupper(trim($promo->code));
        });
    }

    /** @return HasMany<PromoRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoRedemption::class);
    }

    public function toRule(): PromoRule
    {
        return new PromoRule(
            id: $this->id,
            code: $this->code,
            kind: $this->kind,
            value: $this->value,
            startsAt: $this->starts_at?->toDateTimeImmutable(),
            endsAt: $this->ends_at?->toDateTimeImmutable(),
            usageLimit: $this->usage_limit,
            timesUsed: $this->times_used,
            minimumFarePence: $this->minimum_fare_pence,
            vehicleTypeIds: array_map('intval', $this->vehicle_type_ids ?? []),
            routeIds: array_map('intval', $this->route_ids ?? []),
            active: $this->is_active,
        );
    }
}
