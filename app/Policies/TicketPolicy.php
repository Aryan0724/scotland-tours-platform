<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Helpdesk\Models\Ticket;
use App\Models\User;
use App\Support\Auth\Permission;

/** Staff access to tickets. Customers and drivers only reach their own tickets through the API. */
final class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::HelpdeskView);
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->can(Permission::HelpdeskView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::HelpdeskReply);
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        return $user->can(Permission::HelpdeskReply);
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $user->can(Permission::HelpdeskManage);
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return false; // archive instead
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return false;
    }
}
