<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Models\User;
use Musonza\Chat\Models\MessageNotification;

/** Marks every message in a chat as read for one participant (musonza/chat read receipts). */
final class MarkChatRead
{
    public function handle(ChatThread $thread, Customer|Driver|User $participant): int
    {
        return MessageNotification::query()
            ->where('conversation_id', $thread->conversation_id)
            ->where('messageable_type', $participant->getMorphClass())
            ->where('messageable_id', $participant->getKey())
            ->where('is_seen', false)
            ->update(['is_seen' => true, 'updated_at' => now()]);
    }
}
