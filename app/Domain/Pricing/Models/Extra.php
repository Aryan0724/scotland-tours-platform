<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Models;

use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Extra extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'description',
        'price_pence',
        'per_leg',
        'airport_pickup_only',
        'free_on_airport_pickup',
        'max_quantity',
        'is_active',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_pence' => 'integer',
            'per_leg' => 'boolean',
            'airport_pickup_only' => 'boolean',
            'free_on_airport_pickup' => 'boolean',
            'max_quantity' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
