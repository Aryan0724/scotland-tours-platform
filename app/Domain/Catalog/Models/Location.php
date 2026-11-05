<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\LocationType;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Location extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'type',
        'name',
        'slug',
        'code',
        'address',
        'postcode',
        'latitude',
        'longitude',
        'zone_id',
        'free_waiting_minutes',
        'meeting_point',
        'is_active',
        'show_on_website',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'free_waiting_minutes' => 'integer',
            'is_active' => 'boolean',
            'show_on_website' => 'boolean',
        ];
    }

    /** @return BelongsTo<Zone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
