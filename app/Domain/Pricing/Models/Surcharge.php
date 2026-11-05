<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Models;

use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Surcharge extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'kind',
        'value',
        'stackable',
        'start_time',
        'end_time',
        'days_of_week',
        'start_date',
        'end_date',
        'dates',
        'vehicle_type_ids',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => AdjustmentKind::class,
            'value' => 'integer',
            'stackable' => 'boolean',
            'days_of_week' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'dates' => 'array',
            'vehicle_type_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
