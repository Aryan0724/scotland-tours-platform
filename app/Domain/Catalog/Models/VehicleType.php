<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Fleet\Models\Vehicle;
use App\Support\Audit\LogsChanges;
use App\Support\Site\SiteData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VehicleType extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'example_models',
        'description',
        'image_path',
        'passengers',
        'luggage',
        'sort_order',
        'is_bookable',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'passengers' => 'integer',
            'luggage' => 'integer',
            'sort_order' => 'integer',
            'is_bookable' => 'boolean',
        ];
    }

    /** @return HasOne<VehicleRate, $this> */
    public function rate(): HasOne
    {
        return $this->hasOne(VehicleRate::class);
    }

    /** @return HasMany<Vehicle, $this> */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /** @return HasMany<RouteFare, $this> */
    public function routeFares(): HasMany
    {
        return $this->hasMany(RouteFare::class);
    }

    public function imageUrl(): ?string
    {
        return SiteData::vehicleTypeImageUrl($this);
    }
}
