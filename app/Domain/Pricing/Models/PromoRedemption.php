<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoRedemption extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'promo_code_id',
        'booking_id',
        'customer_id',
        'discount_pence',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'discount_pence' => 'integer',
        ];
    }

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
