<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Rules\TripChatWindow;
use App\Domain\Helpdesk\Support\Participants;
use App\Settings\BusinessSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Musonza\Chat\Models\Message;
use Musonza\Chat\Models\MessageNotification;

/**
 * Chats as the customer and driver apps see them. Built for one viewer, because "mine",
 * "unread" and the chat's title depend on who is looking. Never includes phone numbers,
 * emails or surnames.
 */
final class ChatPresenter
{
    public function __construct(
        private readonly TripChatWindow $window,
        private readonly BusinessSettings $business,
    ) {}

    /**
     * @param  iterable<ChatThread>  $threads  with booking, customer and driver loaded
     * @return list<array<string, mixed>>
     */
    public function threads(iterable $threads, Customer|Driver $viewer): array
    {
        $threads = collect($threads);
        $unread = $this->unreadCounts($threads->pluck('conversation_id')->all(), $viewer);

        return $threads->map(fn (ChatThread $t): array => $this->thread($t, $viewer, $unread[$t->conversation_id] ?? 0))->values()->all();
    }

    /** @return array<string, mixed> */
    public function thread(ChatThread $thread, Customer|Driver $viewer, ?int $unread = null): array
    {
        $unread ??= $this->unreadCounts([$thread->conversation_id], $viewer)[$thread->conversation_id] ?? 0;
        [$canReply, $reason] = $this->replyState($thread, $viewer);
        $booking = $thread->booking;

        return [
            'id' => $thread->id,
            'kind' => $thread->kind->value,
            'title' => $this->title($thread, $viewer),
            'status' => $thread->status->value,
            'booking' => $booking !== null ? [
                'reference' => $booking->reference,
                'pickup_at' => $booking->pickup_at->timezone(config('app.timezone'))->toIso8601String(),
            ] : null,
            'can_reply' => $canReply,
            'closed_reason' => $reason,
            'unread' => $unread,
            'last_message' => $thread->last_message_at !== null ? [
                'preview' => $thread->last_message_preview,
                'from' => $thread->last_message_by?->value,
                'at' => $thread->last_message_at->toIso8601String(),
            ] : null,
        ];
    }

    /**
     * @param  iterable<Message>  $messages  with participation.messageable loaded
     * @return list<array<string, mixed>>
     */
    public function messages(iterable $messages, Model $viewer): array
    {
        return collect($messages)->map(function (Message $m) use ($viewer): array {
            $author = $m->participation?->messageable;

            return [
                'id' => (int) $m->getKey(),
                'body' => $m->body,
                'from' => $author !== null ? Participants::partyOf($author)->value : 'staff',
                'from_name' => $author !== null ? Participants::displayName($author) : $this->business->name,
                'mine' => $author !== null && $author->is($viewer),
                'sent_at' => $m->created_at?->toIso8601String(),
            ];
        })->values()->all();
    }

    /**
     * Unread messages per conversation for one person (musonza/chat read receipts).
     *
     * @param  list<int>  $conversationIds
     * @return array<int, int>
     */
    public function unreadCounts(array $conversationIds, Model $viewer): array
    {
        if ($conversationIds === []) {
            return [];
        }

        return MessageNotification::query()
            ->whereIn('conversation_id', $conversationIds)
            ->where('messageable_type', $viewer->getMorphClass())
            ->where('messageable_id', $viewer->getKey())
            ->where('is_seen', false)
            ->whereNull('deleted_at')
            ->selectRaw('conversation_id, count(*) as unread')
            ->groupBy('conversation_id')
            ->pluck('unread', 'conversation_id')
            ->map(fn ($n): int => (int) $n)
            ->all();
    }

    /** @return array{0: bool, 1: string|null} */
    private function replyState(ChatThread $thread, Customer|Driver $viewer): array
    {
        if ($thread->kind !== ThreadKind::Trip) {
            return [true, null]; // writing again reopens a closed support chat
        }

        $booking = $thread->booking;
        if ($booking === null) {
            return [false, 'This chat is closed.'];
        }

        return $this->window->isOpenFor($booking, now())
            ? [true, null]
            : [false, $this->window->closedReasonFor($booking)];
    }

    private function title(ChatThread $thread, Customer|Driver $viewer): string
    {
        if ($thread->kind !== ThreadKind::Trip) {
            return $this->business->name;
        }

        if ($viewer instanceof Customer) {
            return $thread->driver !== null ? 'Your driver '.$thread->driver->first_name : 'Your driver';
        }

        return 'Your passenger '.($thread->customer !== null ? Participants::displayName($thread->customer) : '');
    }

    /**
     * Messages newest first in pages of 50, returned oldest first for display.
     *
     * @return array{messages: Collection<int, Message>, has_more: bool}
     */
    public static function page(ChatThread $thread, ?int $beforeId = null, int $perPage = 50): array
    {
        $rows = Message::query()
            ->where('conversation_id', $thread->conversation_id)
            ->when($beforeId !== null, fn ($q) => $q->where('id', '<', $beforeId))
            ->with('participation.messageable')
            ->orderByDesc('id')
            ->limit($perPage + 1)
            ->get();

        $hasMore = $rows->count() > $perPage;

        return ['messages' => $rows->take($perPage)->reverse()->values(), 'has_more' => $hasMore];
    }
}
