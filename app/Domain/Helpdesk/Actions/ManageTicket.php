<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Helpdesk\Enums\TicketPriority;
use App\Domain\Helpdesk\Models\Ticket;
use App\Models\User;
use Coderflex\LaravelTicket\Models\Category;

/**
 * Staff handling a ticket: assign, priority, category, close (resolved or not), reopen,
 * archive. Uses coderflex/laravel-ticket's methods; every change is in the activity log
 * (the Ticket model logs its changes, with the member of staff as the cause).
 */
final class ManageTicket
{
    public function assign(Ticket $ticket, ?User $assignee): void
    {
        $ticket->update(['assigned_to' => $assignee?->id]);
    }

    public function prioritise(Ticket $ticket, TicketPriority $priority): void
    {
        $ticket->update(['priority' => $priority]);
    }

    public function categorise(Ticket $ticket, ?Category $category): void
    {
        $ticket->update(['category_id' => $category?->id]);
    }

    public function close(Ticket $ticket, bool $resolved): void
    {
        $resolved ? $ticket->closeAsResolved() : $ticket->closeAsUnresolved();
        $ticket->update(['awaiting_reply' => false, 'closed_at' => now()]);
    }

    public function reopen(Ticket $ticket): void
    {
        $ticket->reopenAsUnresolved();
        $ticket->update(['closed_at' => null, 'awaiting_reply' => true]);
    }

    public function archive(Ticket $ticket): void
    {
        $ticket->archive();
        $ticket->update(['awaiting_reply' => false, 'closed_at' => $ticket->closed_at ?? now()]);
    }

    public function lock(Ticket $ticket, bool $locked): void
    {
        $locked ? $ticket->markAsLocked() : $ticket->markAsUnlocked();
    }
}
