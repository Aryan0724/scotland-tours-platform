<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleRate extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'vehicle_type_id',
        'per_mile_pence',
        'minimum_fare_pence',
        'starting_fee_pence',
        'per_hour_pence',
        'minimum_hours',
        'full_day_pence',
        'full_day_hours',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'per_mile_pence' => 'integer',
            'minimum_fare_pence' => 'integer',
            'starting_fee_pence' => 'integer',
            'per_hour_pence' => 'integer',
            'minimum_hours' => 'integer',
            'full_day_pence' => 'integer',
            'full_day_hours' => 'integer',
        ];
    }

    /** @return BelongsTo<VehicleType, $this> */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }
}
