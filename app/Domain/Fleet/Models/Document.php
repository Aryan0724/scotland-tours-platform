<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\DocumentType;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A driver or vehicle compliance document with an expiry date (licences, insurance, MOT).
 * The scanned file is stored with the media library on a private disk.
 */
class Document extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsChanges, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'type',
        'reference_number',
        'issued_on',
        'expires_on',
        'verified_by',
        'verified_at',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'issued_on' => 'date',
            'expires_on' => 'date',
            'verified_at' => 'datetime',
            'reminder_30_sent_at' => 'datetime',
            'reminder_7_sent_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('file')->singleFile()->useDisk('local');
    }

    /** @return MorphTo<Model, $this> */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isExpiredOn(Carbon $date): bool
    {
        return $this->expires_on !== null && $this->expires_on->lt($date->copy()->startOfDay());
    }

    public function expiresWithinDays(int $days, ?Carbon $from = null): bool
    {
        $from ??= now();

        return $this->expires_on !== null
            && $this->expires_on->gte($from->copy()->startOfDay())
            && $this->expires_on->lte($from->copy()->addDays($days)->endOfDay());
    }

    /** @param Builder<self> $query */
    public function scopeExpiringWithin(Builder $query, int $days): void
    {
        $query->whereNotNull('expires_on')
            ->whereBetween('expires_on', [now()->startOfDay(), now()->addDays($days)->endOfDay()]);
    }

    /** @param Builder<self> $query */
    public function scopeExpired(Builder $query): void
    {
        $query->whereNotNull('expires_on')->where('expires_on', '<', now()->startOfDay());
    }
}
