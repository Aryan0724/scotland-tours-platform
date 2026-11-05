<?php

declare(strict_types=1);

namespace App\Domain\Crm\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Enums\LeadLostReason;
use App\Domain\Crm\Enums\LeadService;
use App\Domain\Crm\Enums\LeadSource;
use App\Domain\Crm\Enums\LeadStage;
use App\Domain\Crm\Enums\LeadType;
use App\Domain\Customer\Models\Customer;
use App\Domain\Partner\Models\Partner;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, LogsChanges, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'company',
        'type',
        'service',
        'source',
        'campaign',
        'tracking',
        'stage',
        'assigned_to',
        'customer_id',
        'partner_id',
        'converted_booking_id',
        'travel_date',
        'passengers',
        'estimated_value_pence',
        'message',
        'next_follow_up_at',
        'lost_reason',
        'lost_note',
        'converted_at',
        'lost_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => LeadType::class,
            'service' => LeadService::class,
            'source' => LeadSource::class,
            'stage' => LeadStage::class,
            'lost_reason' => LeadLostReason::class,
            'tracking' => 'array',
            'travel_date' => 'date',
            'passengers' => 'integer',
            'estimated_value_pence' => 'integer',
            'next_follow_up_at' => 'datetime',
            'converted_at' => 'datetime',
            'lost_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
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

    /** @return BelongsTo<Booking, $this> */
    public function convertedBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'converted_booking_id');
    }

    /** @return HasMany<LeadActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest('occurred_at');
    }

    /** @return HasMany<Quotation, $this> */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->latest();
    }

    /** @param Builder<self> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotIn('stage', [LeadStage::Converted, LeadStage::Lost]);
    }

    /** @param Builder<self> $query */
    public function scopeOverdueFollowUp(Builder $query): void
    {
        $query->open()->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<', now());
    }

    /** @param Builder<self> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->can('crm.view_all')) {
            $query->where('assigned_to', $user->id);
        }
    }
}
