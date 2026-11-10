<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Events;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Support\Participants;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Musonza\Chat\Models\Message;

/**
 * A new chat message, pushed over Reverb to everyone watching the chat (customer app, driver
 * app, admin panel) and to the admin inbox. Sent straight away rather than queued: a chat
 * message is only useful while it is fresh. The payload carries no phone numbers or emails.
 */
final class ChatMessageSent implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    /** @var array<string, mixed> */
    public readonly array $payload;

    public function __construct(public readonly ChatThread $thread, Message $message, Customer|Driver|User $sender)
    {
        $this->payload = [
            'thread_id' => $thread->id,
            'kind' => $thread->kind->value,
            'booking_reference' => $thread->booking?->reference,
            'message' => [
                'id' => (int) $message->getKey(),
                'body' => $message->body,
                'from' => Participants::partyOf($sender)->value,
                'from_name' => Participants::displayName($sender),
                'sent_at' => $message->created_at?->toIso8601String(),
            ],
        ];
    }

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("helpdesk.thread.{$this->thread->id}"),
            new PrivateChannel('helpdesk.inbox'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat.message';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
