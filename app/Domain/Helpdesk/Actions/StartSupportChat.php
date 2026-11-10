<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Enums\ThreadStatus;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\ChatThread;
use Illuminate\Support\Facades\DB;
use Musonza\Chat\Chat;
use Musonza\Chat\Models\Conversation;

/**
 * A customer or driver starts a chat with the office, optionally about one of their bookings.
 * If they already have an open chat about the same thing, the message goes there instead of
 * starting another one.
 */
final class StartSupportChat
{
    public function __construct(private readonly SendChatMessage $send) {}

    public function handle(Customer|Driver $who, string $body, ?Booking $booking = null): ChatThread
    {
        if ($booking !== null && ! $this->owns($who, $booking)) {
            throw new HelpdeskRuleViolation('That booking is not yours.');
        }

        $kind = $who instanceof Customer ? ThreadKind::CustomerSupport : ThreadKind::DriverSupport;
        $ownerColumn = $who instanceof Customer ? 'customer_id' : 'driver_id';

        $thread = DB::transaction(function () use ($who, $booking, $kind, $ownerColumn): ChatThread {
            $existing = ChatThread::query()
                ->where('kind', $kind)
                ->where($ownerColumn, $who->id)
                ->where('booking_id', $booking?->id)
                ->where('status', ThreadStatus::Open)
                ->latest('id')
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            /** @var Conversation $conversation */
            $conversation = app(Chat::class)->createConversation(
                [$who],
                array_filter(['booking' => $booking?->reference]),
                $kind->getLabel().' chat',
            );

            return ChatThread::query()->create([
                'conversation_id' => $conversation->getKey(),
                'kind' => $kind,
                'booking_id' => $booking?->id,
                $ownerColumn => $who->id,
            ]);
        });

        $this->send->handle($thread, $who, $body);

        return $thread->refresh();
    }

    private function owns(Customer|Driver $who, Booking $booking): bool
    {
        return $who instanceof Customer ? $booking->customer_id === $who->id : $booking->driver_id === $who->id;
    }
}
