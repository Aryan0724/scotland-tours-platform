<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Enums\ThreadStatus;
use App\Domain\Helpdesk\Events\ChatMessageSent;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Jobs\RemindUnreadChat;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Rules\TripChatWindow;
use App\Domain\Helpdesk\Support\Participants;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Musonza\Chat\Chat;
use Musonza\Chat\Models\Message;
use Musonza\Chat\Models\Participation;
use Throwable;

/**
 * Posts a message in a chat, from a customer, a driver or a member of staff.
 *
 * - Customers and drivers can only write in their own chats; on a trip chat only while the
 *   trip chat window is open (TripChatWindow). Staff can write in any chat at any time.
 * - Staff join the conversation the first time they write in it.
 * - A support chat waits for the office after a customer or driver writes, and stops waiting
 *   when staff reply. A closed support chat reopens when the customer or driver writes again.
 * - Each customer or driver who has not read the message within a few minutes gets a text.
 */
final class SendChatMessage
{
    public function __construct(private readonly TripChatWindow $window) {}

    public function handle(ChatThread $thread, Customer|Driver|User $sender, string $body): Message
    {
        $body = trim($body);
        $max = (int) config('scotland.helpdesk.message_max_length', 2000);
        if ($body === '') {
            throw new HelpdeskRuleViolation('Please write a message.');
        }
        if (mb_strlen($body) > $max) {
            throw new HelpdeskRuleViolation("Messages can be up to {$max} characters.");
        }

        if (! Participants::canUse($thread, $sender)) {
            throw new HelpdeskRuleViolation('You are not part of this chat.');
        }

        $party = Participants::partyOf($sender);
        $thread->loadMissing(['booking', 'conversation']);

        if ($thread->kind === ThreadKind::Trip && $party !== Party::Staff) {
            $booking = $thread->booking;
            if ($booking === null || ! $this->window->isOpenFor($booking, now())) {
                throw new HelpdeskRuleViolation($booking !== null ? $this->window->closedReasonFor($booking) : 'This chat is closed.');
            }
        }

        if (! $thread->isOpen() && $party === Party::Staff) {
            throw new HelpdeskRuleViolation('This chat is closed. Reopen it to reply.');
        }

        $message = DB::transaction(function () use ($thread, $sender, $party, $body): Message {
            $conversation = $thread->conversation;

            $joined = Participation::query()
                ->where('conversation_id', $conversation->getKey())
                ->where('messageable_type', $sender->getMorphClass())
                ->where('messageable_id', $sender->getKey())
                ->exists();
            if (! $joined) {
                $conversation->addParticipants([$sender]);
            }

            /** @var Message $message */
            $message = app(Chat::class)->message($body)->from($sender)->to($conversation)->send();

            $updates = [
                'last_message_at' => $message->created_at,
                'last_message_preview' => Str::limit(Str::squish($body), 157),
                'last_message_by' => $party,
            ];

            if ($thread->kind->needsOfficeReply()) {
                $updates['awaiting_reply'] = $party !== Party::Staff;
            }

            if (! $thread->isOpen()) {
                $updates += ['status' => ThreadStatus::Open, 'closed_at' => null];
            }

            $thread->update($updates);

            return $message;
        });

        try {
            ChatMessageSent::dispatch($thread, $message, $sender);
        } catch (Throwable $e) {
            // The message is saved; apps and the inbox also refresh on their own. Don't fail
            // the send because the WebSocket server is briefly unavailable.
            report($e);
        }

        $this->scheduleReminders($thread, $message, $sender);

        return $message;
    }

    /** A text to each customer or driver in the chat if they have not read it in a few minutes. */
    private function scheduleReminders(ChatThread $thread, Message $message, Customer|Driver|User $sender): void
    {
        $minutes = (int) config('scotland.helpdesk.unread_sms_after_minutes', 0);
        if ($minutes <= 0) {
            return;
        }

        $recipients = [];
        if ($thread->customer_id !== null && ! ($sender instanceof Customer && $sender->id === $thread->customer_id)) {
            $recipients[] = 'customer';
        }
        if ($thread->kind !== ThreadKind::CustomerSupport && $thread->driver_id !== null && ! ($sender instanceof Driver && $sender->id === $thread->driver_id)) {
            $recipients[] = 'driver';
        }

        foreach ($recipients as $who) {
            RemindUnreadChat::dispatch($thread->id, (int) $message->getKey(), $who)->delay(now()->addMinutes($minutes))->afterCommit();
        }
    }
}
