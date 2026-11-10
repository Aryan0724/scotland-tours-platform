<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Enums\ThreadStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Musonza\Chat\Models\Conversation;
use Musonza\Chat\Models\Message;

/**
 * One chat: a musonza/chat conversation plus what it is about and how the office is
 * handling it. Trip chats belong to a booking (customer and driver); support chats are a
 * customer or a driver talking to the office, optionally about a booking.
 *
 * @property int $id
 * @property int $conversation_id
 * @property ThreadKind $kind
 * @property int|null $booking_id
 * @property int|null $customer_id
 * @property int|null $driver_id
 * @property ThreadStatus $status
 * @property bool $awaiting_reply
 * @property int|null $assigned_to
 * @property Carbon|null $last_message_at
 * @property string|null $last_message_preview
 * @property Party|null $last_message_by
 * @property Carbon|null $closed_at
 */
class ChatThread extends Model
{
    protected $table = 'helpdesk_threads';

    /** @var list<string> */
    protected $fillable = [
        'conversation_id',
        'kind',
        'booking_id',
        'customer_id',
        'driver_id',
        'status',
        'awaiting_reply',
        'assigned_to',
        'last_message_at',
        'last_message_preview',
        'last_message_by',
        'closed_at',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'open',
        'awaiting_reply' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => ThreadKind::class,
            'status' => ThreadStatus::class,
            'last_message_by' => Party::class,
            'awaiting_reply' => 'boolean',
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id', 'conversation_id');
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

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'thread_id');
    }

    public function isOpen(): bool
    {
        return $this->status === ThreadStatus::Open;
    }

    /** Short title for lists: "Trip ST-26-H5N2C", "Fiona Grant", "Morag Campbell (driver)". */
    public function title(): string
    {
        return match ($this->kind) {
            ThreadKind::Trip => 'Trip '.($this->booking?->reference ?? ''),
            ThreadKind::CustomerSupport => $this->customer?->name ?? 'Customer',
            ThreadKind::DriverSupport => ($this->driver?->name ?? 'Driver').' (driver)',
        };
    }

    /** @param Builder<self> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', ThreadStatus::Open);
    }

    /** @param Builder<self> $query */
    public function scopeAwaitingReply(Builder $query): void
    {
        $query->where('status', ThreadStatus::Open)->where('awaiting_reply', true);
    }

    /**
     * Chats a customer or driver can see in the app.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, Customer|Driver $party): void
    {
        if ($party instanceof Customer) {
            $query->where('customer_id', $party->id)->whereIn('kind', [ThreadKind::Trip, ThreadKind::CustomerSupport]);

            return;
        }

        $query->where('driver_id', $party->id)->whereIn('kind', [ThreadKind::Trip, ThreadKind::DriverSupport]);
    }
}
