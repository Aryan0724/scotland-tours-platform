<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteFare extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'route_id',
        'vehicle_type_id',
        'one_way_pence',
        'return_pence',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'one_way_pence' => 'integer',
            'return_pence' => 'integer',
        ];
    }

    /** @return BelongsTo<TransferRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(TransferRoute::class, 'route_id');
    }

    /** @return BelongsTo<VehicleType, $this> */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }
}
