<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Rules\BookingReference;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\TicketPriority;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Helpdesk\Support\Participants;
use App\Domain\Helpdesk\Support\StaffAlerts;
use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\User;
use Coderflex\LaravelTicket\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a support ticket: from the customer or driver app, from a chat in the inbox, or by
 * staff after a phone call. The first message is the description. Staff who look after
 * tickets are alerted; a customer who raised it gets an email with the ticket number.
 */
final class RaiseTicket
{
    public function __construct(private readonly StaffAlerts $alerts) {}

    public function handle(
        User $raisedBy,
        Party $source,
        string $title,
        string $description,
        ?Category $category = null,
        ?Booking $booking = null,
        ?Customer $customer = null,
        ?Driver $driver = null,
        ?ChatThread $thread = null,
        TicketPriority $priority = TicketPriority::Normal,
    ): Ticket {
        $title = Str::squish($title);
        $description = trim($description);
        if ($title === '' || $description === '') {
            throw new HelpdeskRuleViolation('Please give the issue a title and describe what happened.');
        }

        // Fill in who it is about from the booking or chat when not given.
        $customer ??= $thread->customer ?? $booking->customer ?? null;
        $driver ??= $source === Party::Driver ? $raisedBy->driver : null;
        $booking ??= $thread?->booking;

        $ticket = DB::transaction(function () use ($raisedBy, $source, $title, $description, $category, $booking, $customer, $driver, $thread, $priority): Ticket {
            $ticket = Ticket::query()->create([
                'uuid' => (string) Str::uuid(),
                'reference' => $this->newReference(),
                'user_id' => $raisedBy->id,
                'customer_id' => $customer?->id,
                'driver_id' => $driver?->id,
                'booking_id' => $booking?->id,
                'thread_id' => $thread?->id,
                'category_id' => $category?->id,
                'source' => $source,
                'title' => Str::limit($title, 180, ''),
                'message' => $description,
                'priority' => $priority,
                'awaiting_reply' => $source !== Party::Staff,
                'last_reply_at' => now(),
            ]);

            $ticket->replies()->create([
                'user_id' => $raisedBy->id,
                'author_role' => $source,
                'is_internal' => false,
                'message' => $description,
            ]);

            return $ticket;
        });

        $this->alerts->notify(new StaffAlert(
            title: "New ticket {$ticket->reference}",
            body: $ticket->title.($booking !== null ? " (booking {$booking->reference})" : ''),
            url: TicketResource::getUrl('view', ['record' => $ticket], panel: 'admin'),
            level: $priority === TicketPriority::High ? 'danger' : 'info',
        ));

        if ($source === Party::Customer && $customer !== null) {
            $customer->notify(new TemplatedNotification('ticket_received', $booking, self::context($ticket, recipient: $customer)));
        }

        return $ticket;
    }

    /**
     * Template placeholders for ticket messages. The greeting uses the recipient's first name,
     * as a ticket need not be about a booking.
     *
     * @return array<string, string>
     */
    public static function context(Ticket $ticket, ?string $reply = null, ?Model $recipient = null): array
    {
        return array_filter([
            'customer_name' => $recipient !== null ? Participants::displayName($recipient) : null,
            'ticket_reference' => $ticket->reference,
            'ticket_title' => $ticket->title,
            'ticket_reply' => $reply !== null ? Str::limit(Str::squish($reply), 300) : null,
        ], static fn (?string $v): bool => $v !== null);
    }

    private function newReference(): string
    {
        do {
            $reference = BookingReference::generate('TK');
        } while (Ticket::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
