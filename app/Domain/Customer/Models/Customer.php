<?php

declare(strict_types=1);

namespace App\Domain\Customer\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Models\Lead;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Elegantly\Invoices\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Musonza\Chat\Traits\Messageable;

class Customer extends Model
{
    use HasFactory, LogsChanges, Messageable, Notifiable, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'company',
        'country',
        'source',
        'tags',
        'preferences',
        'notes',
        'marketing_opt_in',
        'blocked_at',
        'blocked_reason',
        'merged_into_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'marketing_opt_in' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $customer): void {
            $customer->email = $customer->email !== null ? strtolower(trim($customer->email)) : null;
        });
    }

    /** Receipts issued to this customer. @return MorphMany<Invoice, $this> */
    public function receipts(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'buyer')->latest('id');
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<self, $this> */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /** @param Builder<self> $query */
    public function scopeNotMerged(Builder $query): void
    {
        $query->whereNull('merged_into_id');
    }

    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }
}
