<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\TicketPriority;
use App\Domain\Helpdesk\Enums\TicketStatus;
use App\Support\Audit\LogsChanges;
use Coderflex\LaravelTicket\Models\Category;
use Coderflex\LaravelTicket\Models\Ticket as PackageTicket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A support ticket (coderflex/laravel-ticket): lost property, a complaint, a refund or
 * anything that needs following up. Raised from the customer or driver app, from a chat, or
 * by staff for a phone call. Linked to the booking it is about, if any.
 *
 * Status and resolution use the package's columns and methods (open, closed, archived;
 * is_resolved). Changes go through App\Domain\Helpdesk\Actions so every move is logged.
 *
 * @property int $id
 * @property string $reference
 * @property int|null $user_id
 * @property int|null $customer_id
 * @property int|null $driver_id
 * @property int|null $booking_id
 * @property int|null $thread_id
 * @property int|null $category_id
 * @property Party $source
 * @property string $title
 * @property string|null $message
 * @property TicketPriority $priority
 * @property TicketStatus $status
 * @property bool $is_resolved
 * @property bool $is_locked
 * @property int|null $assigned_to
 * @property bool $awaiting_reply
 * @property Carbon|null $last_reply_at
 * @property Carbon|null $closed_at
 */
class Ticket extends PackageTicket
{
    use LogsChanges;

    /** @var list<string> every column the package and our actions write (also what the audit log records) */
    protected $fillable = [
        'uuid',
        'reference',
        'user_id',
        'customer_id',
        'driver_id',
        'booking_id',
        'thread_id',
        'category_id',
        'source',
        'title',
        'message',
        'priority',
        'status',
        'is_resolved',
        'is_locked',
        'assigned_to',
        'last_reply_at',
        'awaiting_reply',
        'closed_at',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'priority' => 'normal',
        'status' => 'open',
        'is_resolved' => false,
        'is_locked' => false,
        'awaiting_reply' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source' => Party::class,
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'is_resolved' => 'boolean',
            'is_locked' => 'boolean',
            'awaiting_reply' => 'boolean',
            'last_reply_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        return 'helpdesk_tickets';
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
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

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<ChatThread, $this> */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'thread_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<TicketMessage, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(TicketMessage::class, 'ticket_id')->orderBy('id');
    }

    /** @return HasMany<TicketMessage, $this> */
    public function publicReplies(): HasMany
    {
        return $this->replies()->where('is_internal', false);
    }

    public function isOpen(): bool
    {
        return $this->status === TicketStatus::Open;
    }

    /** @param Builder<self> $query */
    public function scopeNeedsReply(Builder $query): void
    {
        $query->where('status', TicketStatus::Open)->where('awaiting_reply', true);
    }

    /** @return list<string> */
    protected function auditExcept(): array
    {
        return ['uuid', 'last_reply_at', 'updated_at'];
    }
}
