<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Jobs;

use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Musonza\Chat\Models\Message;
use Musonza\Chat\Models\MessageNotification;

/**
 * Texts a customer or driver who has not read a chat message after a few minutes (the apps
 * may be closed and push is not set up yet). Only the newest message in a burst sends a text,
 * and nothing is sent once they have read it.
 */
final class RemindUnreadChat implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $threadId,
        public readonly int $messageId,
        public readonly string $recipient, // customer | driver
    ) {}

    public function handle(): void
    {
        $thread = ChatThread::query()->with(['customer', 'driver', 'booking'])->find($this->threadId);
        if ($thread === null || ! $thread->isOpen()) {
            return;
        }

        $newest = (int) Message::query()->where('conversation_id', $thread->conversation_id)->max('id');
        if ($newest !== $this->messageId) {
            return; // a later message will send its own reminder
        }

        $person = $this->recipient === 'driver' ? $thread->driver : $thread->customer;
        if ($person === null) {
            return;
        }

        $unseen = MessageNotification::query()
            ->where('message_id', $this->messageId)
            ->where('messageable_type', $person->getMorphClass())
            ->where('messageable_id', $person->getKey())
            ->where('is_seen', false)
            ->exists();

        if (! $unseen) {
            return;
        }

        // The newest message is this one, so the chat's last sender wrote it.
        $from = match ($thread->last_message_by) {
            Party::Driver => 'your driver',
            Party::Customer => 'your passenger',
            default => 'our team',
        };

        $person->notify(new TemplatedNotification('chat_unread', $thread->booking, [
            'chat_from' => $from,
        ]));
    }
}
