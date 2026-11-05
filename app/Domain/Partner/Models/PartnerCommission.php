<?php

declare(strict_types=1);

namespace App\Domain\Partner\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Partner\Enums\CommissionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerCommission extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'partner_id',
        'booking_id',
        'partner_statement_id',
        'booking_value_pence',
        'amount_pence',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'booking_value_pence' => 'integer',
            'amount_pence' => 'integer',
            'status' => CommissionStatus::class,
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<PartnerStatement, $this> */
    public function statement(): BelongsTo
    {
        return $this->belongsTo(PartnerStatement::class, 'partner_statement_id');
    }
}
