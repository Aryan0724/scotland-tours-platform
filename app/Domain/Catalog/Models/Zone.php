<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'latitude',
        'longitude',
        'radius_metres',
        'postcode_prefixes',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_metres' => 'integer',
            'postcode_prefixes' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Location, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }
}
