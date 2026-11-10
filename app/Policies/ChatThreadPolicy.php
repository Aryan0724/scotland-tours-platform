<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Helpdesk\Models\ChatThread;
use App\Models\User;
use App\Support\Auth\Permission;

/** Staff access to chats in the admin inbox. Customers and drivers are checked by Helpdesk\Support\Participants. */
final class ChatThreadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::HelpdeskView);
    }

    public function view(User $user, ChatThread $thread): bool
    {
        return $user->can(Permission::HelpdeskView);
    }

    public function reply(User $user, ChatThread $thread): bool
    {
        return $user->can(Permission::HelpdeskReply);
    }

    public function update(User $user, ChatThread $thread): bool
    {
        return $user->can(Permission::HelpdeskManage);
    }

    public function create(User $user): bool
    {
        return false; // chats start from the apps
    }

    public function delete(User $user, ChatThread $thread): bool
    {
        return false; // chats are a record of what was said
    }

    public function forceDelete(User $user, ChatThread $thread): bool
    {
        return false;
    }
}
