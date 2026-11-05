<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'author_name',
        'author_location',
        'rating',
        'body',
        'source',
        'booking_id',
        'is_published',
        'reviewed_on',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_published' => 'boolean',
            'reviewed_on' => 'date',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
