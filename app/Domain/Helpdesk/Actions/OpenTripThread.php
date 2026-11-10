<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Models\ChatThread;
use Illuminate\Support\Facades\DB;
use Musonza\Chat\Chat;
use Musonza\Chat\Models\Conversation;
use Musonza\Chat\Models\Participation;

/**
 * The chat between a booking's customer and its driver. Created the first time anyone opens
 * it, and kept in step with the booking: if the driver changes, the new driver joins and the
 * old one can no longer open it, so a driver only ever sees chats for jobs they still have.
 */
final class OpenTripThread
{
    public function handle(Booking $booking): ChatThread
    {
        return DB::transaction(function () use ($booking): ChatThread {
            // Lock the booking so two first opens at the same moment cannot create two chats.
            $booking = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->with(['customer', 'driver'])->firstOrFail();

            $thread = ChatThread::query()
                ->where('kind', ThreadKind::Trip)
                ->where('booking_id', $booking->id)
                ->with('conversation')
                ->first();

            if ($thread === null) {
                /** @var Conversation $conversation */
                $conversation = app(Chat::class)->createConversation(
                    array_values(array_filter([$booking->customer, $booking->driver])),
                    ['booking' => $booking->reference],
                    "Trip {$booking->reference}",
                );

                return ChatThread::query()->create([
                    'conversation_id' => $conversation->getKey(),
                    'kind' => ThreadKind::Trip,
                    'booking_id' => $booking->id,
                    'customer_id' => $booking->customer_id,
                    'driver_id' => $booking->driver_id,
                ]);
            }

            // A new driver (or a merged customer record) joins the chat. Earlier participants
            // stay in the conversation so their messages keep their author, but they lose
            // access at once: Participants::canUse() checks the booking itself.
            $joined = Participation::query()->where('conversation_id', $thread->conversation_id)
                ->get(['messageable_type', 'messageable_id'])
                ->map(fn (Participation $p): string => $p->messageable_type.':'.$p->messageable_id)
                ->all();
            $joining = array_values(array_filter(
                [$booking->customer, $booking->driver],
                fn ($who): bool => $who !== null && ! in_array($who->getMorphClass().':'.$who->getKey(), $joined, true),
            ));
            if ($joining !== []) {
                $thread->conversation->addParticipants($joining);
            }

            if ($thread->driver_id !== $booking->driver_id || $thread->customer_id !== $booking->customer_id) {
                $thread->update(['driver_id' => $booking->driver_id, 'customer_id' => $booking->customer_id]);
            }

            return $thread;
        });
    }
}
