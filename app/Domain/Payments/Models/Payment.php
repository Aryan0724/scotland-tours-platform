<?php

declare(strict_types=1);

namespace App\Domain\Payments\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'booking_id',
        'kind',
        'provider',
        'provider_reference',
        'method',
        'amount_pence',
        'status',
        'reason',
        'processed_by',
        'meta',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'status' => PaymentRecordStatus::class,
            'amount_pence' => 'integer',
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
