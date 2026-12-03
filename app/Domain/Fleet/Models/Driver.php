<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Models;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Fleet\Enums\DriverPayModel;
use App\Domain\Fleet\Enums\DriverStatus;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Bavix\Wallet\Interfaces\Confirmable;
use Bavix\Wallet\Interfaces\Wallet;
use Bavix\Wallet\Traits\CanConfirm;
use Bavix\Wallet\Traits\HasWallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Musonza\Chat\Traits\Messageable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A driver, and (through bavix/laravel-wallet) their pay ledger: trip earnings are credits
 * awaiting approval, fares they collected and payouts are debits; the balance is what the
 * company owes them (negative: what they owe the company).
 */
class Driver extends Model implements Confirmable, HasMedia, Wallet
{
    use CanConfirm, HasFactory, HasWallet, InteractsWithMedia, LogsChanges, Messageable, Notifiable, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'pay_model' => 'percentage',
        'pay_rate' => 0,
    ];

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'phv_badge_number',
        'licensing_authority',
        'vehicle_id',
        'status',
        'pay_model',
        'pay_rate',
        'joined_on',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => DriverStatus::class,
            'pay_model' => DriverPayModel::class,
            'pay_rate' => 'integer',
            'joined_on' => 'date',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }

    /** @return Attribute<string, never> */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return MorphMany<Document, $this> */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<DriverShift, $this> */
    public function shifts(): HasMany
    {
        return $this->hasMany(DriverShift::class);
    }

    /** @return HasMany<DriverUnavailability, $this> */
    public function unavailabilities(): HasMany
    {
        return $this->hasMany(DriverUnavailability::class);
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', DriverStatus::Active);
    }

    /** @return array<string, ?string> */
    public function documentExpiries(): array
    {
        return Vehicle::latestExpiries($this->documents);
    }

    public function isWithinShift(Carbon $at): bool
    {
        if ($this->shifts->isEmpty()) {
            return true; // no shift pattern set: treat as flexible
        }

        $time = $at->format('H:i:s');
        $todayShifts = $this->shifts->where('day_of_week', (int) $at->isoWeekday());

        $inToday = $todayShifts->contains(fn (DriverShift $s): bool => $s->starts_at <= $s->ends_at
            ? ($time >= $s->starts_at && $time <= $s->ends_at)
            : ($time >= $s->starts_at));

        if ($inToday) {
            return true;
        }

        // Overnight shifts that started yesterday (starts_at > ends_at) carry into early morning today.
        $yesterdayShifts = $this->shifts->where('day_of_week', (int) $at->copy()->subDay()->isoWeekday());

        return $yesterdayShifts->contains(fn (DriverShift $s): bool => $s->starts_at > $s->ends_at && $time <= $s->ends_at);
    }

    public function isUnavailableAt(Carbon $at): bool
    {
        return $this->unavailabilities->contains(fn (DriverUnavailability $u): bool => $at->between($u->starts_at, $u->ends_at));
    }

    /**
     * Active jobs that could clash with a new one, as plain facts for DispatchCheck.
     *
     * @return list<array{reference: string, starts_at: \DateTimeImmutable, minutes: int}>
     */
    public function jobsAround(Carbon $at, ?int $exceptBookingId = null): array
    {
        return $this->bookings()
            ->whereIn('status', array_map(fn (BookingStatus $s) => $s->value, [BookingStatus::Assigned, BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress]))
            ->whereBetween('pickup_at', [$at->copy()->subHours(12), $at->copy()->addHours(12)])
            ->when($exceptBookingId, fn (Builder $q) => $q->whereKeyNot($exceptBookingId))
            ->get(['id', 'reference', 'pickup_at', 'estimated_minutes', 'hours'])
            ->map(fn (Booking $b): array => [
                'reference' => $b->reference,
                'starts_at' => $b->pickup_at->toDateTimeImmutable(),
                'minutes' => $b->durationMinutes(),
            ])
            ->values()
            ->all();
    }

    public function routeNotificationForSms(): string
    {
        return $this->phone;
    }
}
