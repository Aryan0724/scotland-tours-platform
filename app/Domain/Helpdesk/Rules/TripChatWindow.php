<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Rules;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use DateTimeInterface;

/**
 * When a customer and their driver may message each other: from the moment the driver
 * accepts the job until a few hours after drop-off (for lost property and "where are you?").
 * Before acceptance there is nobody to talk to; after the window, contact goes through the
 * office, so drivers and customers are not reachable by each other indefinitely.
 * The office can read and write at any time.
 */
final class TripChatWindow
{
    private const LIVE = [BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress];

    public function __construct(private readonly int $hoursAfterCompletion) {}

    public function isOpen(BookingStatus $status, ?DateTimeInterface $completedAt, DateTimeInterface $now): bool
    {
        if (in_array($status, self::LIVE, true)) {
            return true;
        }

        if ($status !== BookingStatus::Completed || $completedAt === null || $this->hoursAfterCompletion <= 0) {
            return false;
        }

        return $now->getTimestamp() <= $completedAt->getTimestamp() + $this->hoursAfterCompletion * 3600;
    }

    public function isOpenFor(Booking $booking, DateTimeInterface $now): bool
    {
        return $this->isOpen(self::statusOf($booking), self::completedAt($booking), $now);
    }

    public function closedReasonFor(Booking $booking): string
    {
        return $this->closedReason(self::statusOf($booking));
    }

    /** Plain-English reason the chat is closed, for the apps. */
    public function closedReason(BookingStatus $status): string
    {
        return match (true) {
            in_array($status, [BookingStatus::Pending, BookingStatus::Confirmed, BookingStatus::Assigned], true) => 'You can message your driver once they have accepted the trip.',
            $status === BookingStatus::Completed => 'This chat has closed. If you need anything, please contact us.',
            default => 'This chat is closed. If you need anything, please contact us.',
        };
    }

    private static function statusOf(Booking $booking): BookingStatus
    {
        /** @var BookingStatus $status the model casts it */
        $status = $booking->status;

        return $status;
    }

    private static function completedAt(Booking $booking): ?DateTimeInterface
    {
        /** @var DateTimeInterface|null $at the model casts it */
        $at = $booking->completed_at;

        return $at;
    }
}
