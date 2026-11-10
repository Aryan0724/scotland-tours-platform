<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Support;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Database\Eloquent\Model;
use Musonza\Chat\Models\Message;
use Musonza\Chat\Models\Participation;

/**
 * Who takes part in chats. Customers and drivers join as themselves (a guest customer has no
 * user account but can still chat about their booking); staff join as their user account.
 */
final class Participants
{
    /**
     * Eager-load these on chat messages to know who wrote each one.
     *
     * @return list<string>
     */
    public static function authorRelations(): array
    {
        return ['participation.messageable'];
    }

    /** Who wrote a chat message (musonza/chat): a customer, a driver or a staff user; null if they have left. */
    public static function authorOf(Message $message): ?Model
    {
        $participation = $message->relationLoaded('participation') ? $message->getRelation('participation') : $message->participation()->first();
        if (! $participation instanceof Participation) {
            return null;
        }

        $author = $participation->relationLoaded('messageable') ? $participation->getRelation('messageable') : $participation->messageable()->first();

        return $author instanceof Model ? $author : null;
    }

    public static function partyOf(Model $participant): Party
    {
        return match (true) {
            $participant instanceof Customer => Party::Customer,
            $participant instanceof Driver => Party::Driver,
            default => Party::Staff,
        };
    }

    /** Name shown in a chat: first names only, so surnames of drivers and staff stay private. */
    public static function displayName(Model $participant): string
    {
        $first = static fn (string $name): string => strtok($name, ' ') ?: $name;

        return match (true) {
            $participant instanceof Customer => $first((string) $participant->name),
            $participant instanceof Driver => (string) $participant->first_name,
            $participant instanceof User => $first((string) $participant->name),
            default => 'Office',
        };
    }

    /** Whether this customer, driver or staff member may read and write in the chat. */
    public static function canUse(ChatThread $thread, Customer|Driver|User $who): bool
    {
        if ($who instanceof User) {
            return $who->is_active && $who->isStaff() && $who->can('reply', $thread);
        }

        if ($thread->kind === ThreadKind::Trip) {
            // Always checked against the booking itself, so a driver taken off a job loses
            // the chat at once, even before the chat's own record catches up.
            $thread->loadMissing('booking');
            $booking = $thread->booking;

            return $booking !== null && ($who instanceof Customer
                ? $booking->customer_id === $who->id
                : $booking->driver_id === $who->id);
        }

        return $who instanceof Customer
            ? $thread->kind === ThreadKind::CustomerSupport && $thread->customer_id === $who->id
            : $thread->kind === ThreadKind::DriverSupport && $thread->driver_id === $who->id;
    }

    /**
     * The customer or driver an app user acts as (same rule as the token abilities in
     * AuthController), or null for staff and unverified customers.
     */
    public static function forAppUser(User $user): Customer|Driver|null
    {
        if ($user->hasRole(Role::Driver->value) && $user->driver !== null) {
            return $user->driver;
        }

        if ($user->hasRole(Role::Customer->value) && $user->email_verified_at !== null) {
            return $user->customer;
        }

        return null;
    }
}
