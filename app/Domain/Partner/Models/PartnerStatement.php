<?php

declare(strict_types=1);

namespace App\Domain\Partner\Models;

use App\Domain\Partner\Enums\StatementStatus;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerStatement extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'partner_id',
        'number',
        'period_start',
        'period_end',
        'bookings_count',
        'bookings_value_pence',
        'commission_pence',
        'invoice_total_pence',
        'status',
        'approved_by',
        'approved_at',
        'sent_at',
        'paid_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'bookings_count' => 'integer',
            'bookings_value_pence' => 'integer',
            'commission_pence' => 'integer',
            'invoice_total_pence' => 'integer',
            'status' => StatementStatus::class,
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** @return HasMany<PartnerCommission, $this> */
    public function commissions(): HasMany
    {
        return $this->hasMany(PartnerCommission::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
