<?php

declare(strict_types=1);

use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Support\Participants;
use App\Models\User;
use App\Support\Auth\Permission;
use Illuminate\Support\Facades\Broadcast;

// Live driver positions and status for the operations centre: dispatch staff only.
Broadcast::channel('operations', static fn (User $user): bool => $user->is_active && $user->can(Permission::BookingsAssignDriver));

// Chats: everyone in the chat (customer, driver) and staff who can see chats. App users
// authorise with their bearer token at /api/v1/broadcasting/auth; staff with their session.
Broadcast::channel('helpdesk.thread.{thread}', static function (User $user, ChatThread $thread): bool {
    if ($user->isStaff()) {
        return $user->is_active && $user->can('view', $thread);
    }

    $party = Participants::forAppUser($user);

    return $party !== null && Participants::canUse($thread, $party);
});

// The admin inbox: new messages in any chat.
Broadcast::channel('helpdesk.inbox', static fn (User $user): bool => $user->is_active && $user->isStaff() && $user->can(Permission::HelpdeskView));
