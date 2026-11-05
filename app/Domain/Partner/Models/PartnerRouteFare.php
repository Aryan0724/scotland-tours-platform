<?php

declare(strict_types=1);

namespace App\Domain\Partner\Models;

use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleType;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerRouteFare extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'partner_id',
        'route_id',
        'vehicle_type_id',
        'fare_pence',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fare_pence' => 'integer',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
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
