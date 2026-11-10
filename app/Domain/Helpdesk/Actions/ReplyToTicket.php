<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\TicketStatus;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Helpdesk\Models\TicketMessage;
use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds a reply to a ticket.
 *
 * - Staff replies go to the customer or driver by email (and text, if that template is on);
 *   internal notes stay in the admin panel.
 * - A customer or driver replying to a closed ticket reopens it.
 * - The ticket waits for the office after a customer or driver writes, and stops waiting
 *   when staff reply.
 */
final class ReplyToTicket
{
    public function handle(Ticket $ticket, User $author, Party $as, string $body, bool $internal = false): TicketMessage
    {
        $body = trim($body);
        if ($body === '') {
            throw new HelpdeskRuleViolation('Please write a reply.');
        }
        if ($internal && $as !== Party::Staff) {
            throw new HelpdeskRuleViolation('Only staff can add notes.');
        }
        if ($ticket->is_locked && $as !== Party::Staff) {
            throw new HelpdeskRuleViolation('This ticket is closed for replies. Please contact us if you need anything else.');
        }
        if ($ticket->status === TicketStatus::Archived) {
            throw new HelpdeskRuleViolation('This ticket is archived.');
        }

        $message = DB::transaction(function () use ($ticket, $author, $as, $body, $internal): TicketMessage {
            /** @var TicketMessage $message */
            $message = $ticket->replies()->create([
                'user_id' => $author->id,
                'author_role' => $as,
                'is_internal' => $internal,
                'message' => $body,
            ]);

            if ($internal) {
                return $message;
            }

            $updates = ['last_reply_at' => now(), 'awaiting_reply' => $as !== Party::Staff];
            if ($as !== Party::Staff && ! $ticket->isOpen()) {
                $updates += ['status' => TicketStatus::Open, 'is_resolved' => false, 'closed_at' => null];
                activity('helpdesk')->performedOn($ticket)->causedBy($author)->log('Ticket reopened by a reply');
            }
            $ticket->update($updates);

            return $message;
        });

        if ($internal) {
            return $message;
        }

        if ($as === Party::Staff) {
            $ticket->loadMissing(['customer', 'driver', 'booking']);
            $recipient = $ticket->source === Party::Driver ? $ticket->driver : ($ticket->customer ?? $ticket->driver);
            $recipient?->notify(new TemplatedNotification('ticket_reply', $ticket->booking, RaiseTicket::context($ticket, $body, $recipient)));
        } elseif ($ticket->assigned_to !== null && ($assignee = $ticket->assignedToUser()->first()) instanceof User) {
            $assignee->notify(new StaffAlert(
                title: "Reply on ticket {$ticket->reference}",
                body: $ticket->title,
                url: TicketResource::getUrl('view', ['record' => $ticket], panel: 'admin'),
            ));
        }

        return $message;
    }
}
