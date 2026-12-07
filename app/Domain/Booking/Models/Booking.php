<?php

declare(strict_types=1);

namespace App\Domain\Booking\Models;

use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\CancelledBy;
use App\Domain\Booking\Enums\ChangeRequestStatus;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Crm\Models\Lead;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Partner\Models\Partner;
use App\Domain\Partner\Models\PartnerCommission;
use App\Domain\Payments\Models\Payment;
use App\Domain\Pricing\Engine\ServiceType;
use App\Domain\Pricing\Models\PromoCode;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Elegantly\Invoices\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A booked journey. The fare is frozen in quote_snapshot and total_pence when the
 * booking is made, so later rate changes never alter it. A return journey is a second
 * booking linked by return_of_id; it is paid as part of the outward booking.
 *
 * @property Carbon $pickup_at
 */
class Booking extends Model
{
    use HasFactory, LogsChanges, SoftDeletes;

    /** Columns staff may not change through mass assignment; status moves go through actions. */
    protected $guarded = ['id', 'reference', 'status', 'payment_status', 'paid_pence', 'refunded_pence', 'quote_snapshot', 'quoted_total_pence', 'total_pence', 'tax_pence', 'fare_override_reason', 'fare_overridden_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source' => BookingSource::class,
            'service_type' => ServiceType::class,
            'status' => BookingStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'cancelled_by_type' => CancelledBy::class,
            'pickup_at' => 'datetime',
            'flight_eta_at' => 'datetime',
            'assigned_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'pickup_latitude' => 'float',
            'pickup_longitude' => 'float',
            'dropoff_latitude' => 'float',
            'dropoff_longitude' => 'float',
            'estimated_miles' => 'float',
            'estimated_minutes' => 'integer',
            'hours' => 'integer',
            'passengers' => 'integer',
            'luggage' => 'integer',
            'stops' => 'array',
            'quote_snapshot' => 'array',
            'extras' => 'array',
            'flags' => 'array',
            'tracking' => 'array',
            'quoted_total_pence' => 'integer',
            'total_pence' => 'integer',
            'tax_pence' => 'integer',
            'paid_pence' => 'integer',
            'refunded_pence' => 'integer',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<VehicleType, $this> */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'pickup_location_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function dropoffLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'dropoff_location_id');
    }

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /** @return BelongsTo<self, $this> */
    public function outward(): BelongsTo
    {
        return $this->belongsTo(self::class, 'return_of_id');
    }

    /** @return HasOne<self, $this> */
    public function returnLeg(): HasOne
    {
        return $this->hasOne(self::class, 'return_of_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<BookingStatusChange, $this> */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(BookingStatusChange::class)->latest('created_at');
    }

    /** @return HasMany<BookingChangeRequest, $this> */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(BookingChangeRequest::class)->latest();
    }

    public function pendingChangeRequestsCount(): int
    {
        return $this->changeRequestsCountFor('pending_change_requests_count', ChangeRequestStatus::Pending);
    }

    public function approvedChangeRequestsCount(): int
    {
        return $this->changeRequestsCountFor('approved_change_requests_count', ChangeRequestStatus::Approved);
    }

    private function changeRequestsCountFor(string $withCountAttribute, ChangeRequestStatus $status): int
    {
        $attributes = $this->getAttributes();
        if (array_key_exists($withCountAttribute, $attributes)) {
            return (int) $attributes[$withCountAttribute];
        }

        return $this->changeRequests()->where('status', $status)->count();
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /** Receipts issued for this booking (elegantly/laravel-invoices records). @return MorphMany<Invoice, $this> */
    public function receipts(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'invoiceable')->latest('id');
    }

    /** Emails and SMS sent about this booking. @return MorphMany<MessageLog, $this> */
    public function messageLogs(): MorphMany
    {
        return $this->morphMany(MessageLog::class, 'subject')->latest('id');
    }

    /** @return HasOne<PartnerCommission, $this> */
    public function commission(): HasOne
    {
        return $this->hasOne(PartnerCommission::class);
    }

    // ----- Query scopes -----

    /** @param Builder<self> $query */
    public function scopeNeedsDriver(Builder $query): void
    {
        $query->where('status', BookingStatus::Confirmed)->whereNull('driver_id');
    }

    /** @param Builder<self> $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('pickup_at', '>=', now())
            ->whereNotIn('status', [BookingStatus::Completed, BookingStatus::Cancelled, BookingStatus::Refunded]);
    }

    /** @param Builder<self> $query */
    public function scopeOnDay(Builder $query, Carbon $day): void
    {
        $query->whereBetween('pickup_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
    }

    /** @param Builder<self> $query */
    public function scopeRevenue(Builder $query): void
    {
        // Qualified, because report queries join tables that also have a status column.
        $query->whereNull($query->qualifyColumn('return_of_id'))
            ->whereNotIn($query->qualifyColumn('status'), [BookingStatus::Pending, BookingStatus::Cancelled, BookingStatus::Refunded]);
    }

    // ----- Behaviour -----

    public function isReturnLeg(): bool
    {
        return $this->return_of_id !== null;
    }

    public function isAirportPickup(): bool
    {
        return $this->pickupLocation?->type?->value === 'airport';
    }

    /** How long the driver is busy: trip time, or the hire hours. */
    public function durationMinutes(): int
    {
        if ($this->hours) {
            return $this->hours * 60;
        }

        return max(30, (int) ($this->estimated_minutes ?? 60));
    }

    public function balancePence(): int
    {
        if (in_array($this->status, [BookingStatus::Cancelled, BookingStatus::Refunded], true)) {
            return 0;
        }

        return max(0, $this->total_pence - $this->paid_pence + $this->refunded_pence);
    }

    public function refundablePence(): int
    {
        return max(0, $this->paid_pence - $this->refunded_pence);
    }

    public function hasFlag(string $flag): bool
    {
        return in_array($flag, $this->flags ?? [], true);
    }

    public function journeyLabel(): string
    {
        if ($this->service_type === ServiceType::Hourly) {
            return "{$this->hours} hours from {$this->pickup_address}";
        }

        return "{$this->pickup_address} → {$this->dropoff_address}";
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Bookings use guarded rather than fillable, so log the attributes that matter.
        return LogOptions::defaults()
            ->useLogName('booking')
            ->logOnly(['status', 'payment_status', 'pickup_at', 'pickup_address', 'dropoff_address', 'passengers', 'vehicle_type_id', 'driver_id', 'vehicle_id', 'total_pence', 'refunded_pence', 'fare_override_reason', 'cancellation_reason', 'internal_notes', 'flags'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
