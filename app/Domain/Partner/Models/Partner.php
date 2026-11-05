<?php

declare(strict_types=1);

namespace App\Domain\Partner\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Partner\Enums\PartnerRateType;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Enums\PartnerType;
use App\Domain\Partner\Enums\PaymentTerms;
use App\Domain\Pricing\Engine\Rules\PartnerTerms;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Partner extends Model
{
    use HasFactory, LogsChanges, Notifiable, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'type',
        'company_name',
        'contact_name',
        'email',
        'phone',
        'address',
        'vat_number',
        'pickup_location_id',
        'rate_type',
        'discount_bps',
        'payment_terms',
        'payment_terms_days',
        'booking_slug',
        'status',
        'bookings_on_hold',
        'account_manager_id',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'rate_type' => PartnerRateType::class,
            'payment_terms' => PaymentTerms::class,
            'status' => PartnerStatus::class,
            'discount_bps' => 'integer',
            'payment_terms_days' => 'integer',
            'bookings_on_hold' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $partner): void {
            $partner->booking_slug ??= Str::slug($partner->company_name).'-'.Str::lower(Str::random(4));
        });
    }

    /** @return HasMany<PartnerRouteFare, $this> */
    public function routeFares(): HasMany
    {
        return $this->hasMany(PartnerRouteFare::class);
    }

    /** @return HasMany<PartnerCommissionRule, $this> */
    public function commissionRules(): HasMany
    {
        return $this->hasMany(PartnerCommissionRule::class);
    }

    /** @return HasMany<PartnerCommission, $this> */
    public function commissions(): HasMany
    {
        return $this->hasMany(PartnerCommission::class);
    }

    /** @return HasMany<PartnerStatement, $this> */
    public function statements(): HasMany
    {
        return $this->hasMany(PartnerStatement::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'pickup_location_id');
    }

    /** @return BelongsTo<User, $this> */
    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function bookingUrl(): string
    {
        return rtrim((string) config('scotland.website_url'), '/').'/book?partner='.$this->booking_slug;
    }

    public function toTerms(): PartnerTerms
    {
        $fixed = [];
        if ($this->rate_type === PartnerRateType::FixedFares) {
            foreach ($this->routeFares as $fare) {
                $fixed[$fare->route_id.':'.$fare->vehicle_type_id] = $fare->fare_pence;
            }
        }

        return new PartnerTerms(
            partnerId: $this->id,
            name: $this->company_name,
            discountBps: $this->rate_type === PartnerRateType::Discount ? $this->discount_bps : 0,
            fixedFares: $fixed,
            active: $this->status === PartnerStatus::Active,
            bookingsOnHold: $this->bookings_on_hold,
        );
    }

    public function routeNotificationForMail(): ?string
    {
        return $this->email;
    }
}
