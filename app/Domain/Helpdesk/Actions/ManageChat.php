<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Helpdesk\Enums\ThreadStatus;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Models\User;

/** Staff handling a chat in the inbox: assign it, mark it done, close or reopen it. Each step is logged. */
final class ManageChat
{
    public function assign(ChatThread $thread, ?User $assignee, User $by): void
    {
        $thread->update(['assigned_to' => $assignee?->id]);
        $this->log($thread, $by, $assignee !== null ? "Assigned to {$assignee->name}" : 'Unassigned');
    }

    /** The office has dealt with it but the chat stays open for further messages. */
    public function markAnswered(ChatThread $thread, User $by): void
    {
        $thread->update(['awaiting_reply' => false]);
        $this->log($thread, $by, 'Marked as answered');
    }

    public function close(ChatThread $thread, User $by): void
    {
        $thread->update(['status' => ThreadStatus::Closed, 'awaiting_reply' => false, 'closed_at' => now()]);
        $this->log($thread, $by, 'Closed');
    }

    public function reopen(ChatThread $thread, User $by): void
    {
        $thread->update(['status' => ThreadStatus::Open, 'closed_at' => null]);
        $this->log($thread, $by, 'Reopened');
    }

    private function log(ChatThread $thread, User $by, string $what): void
    {
        activity('helpdesk')->performedOn($thread)->causedBy($by)->log("Chat: {$what}");
    }
}
