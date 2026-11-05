<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exceptions;

use App\Domain\Booking\Enums\BookingStatus;
use DomainException;

/**
 * A booking request or change that breaks a business rule. The message is written for
 * the person who caused it and is safe to show in the admin panel, apps or website.
 */
final class BookingRuleViolation extends DomainException
{
    /** @param list<string> $details */
    public function __construct(string $message, public readonly array $details = [])
    {
        parent::__construct($message);
    }

    public static function unknownPlace(string $which): self
    {
        return new self("We couldn't find the {$which} address. Choose it from the suggestions, or call us to book.");
    }

    public static function tooSoon(int $minutes): self
    {
        $hours = intdiv($minutes, 60);

        return new self("Online bookings need at least {$hours} hours' notice. For sooner pick-ups, please call us.");
    }

    public static function tooManyPassengers(int $max): self
    {
        return new self("We can carry up to {$max} passengers in one booking. For larger groups, send us an enquiry.");
    }

    public static function vehicleTooSmall(string $vehicle, int $seats): self
    {
        return new self("The {$vehicle} seats {$seats}. Choose a larger vehicle for your party.");
    }

    public static function illegalTransition(BookingStatus $from, BookingStatus $to): self
    {
        return new self("A booking that is {$from->getLabel()} can't be moved to {$to->getLabel()}.");
    }

    public static function customerBlocked(): self
    {
        return new self('We are unable to accept this booking online. Please call the booking desk.');
    }

    /** @param list<string> $problems */
    public static function dispatchBlocked(array $problems): self
    {
        return new self('This driver cannot take the job: '.implode(' ', $problems), $problems);
    }

    public static function notEditable(BookingStatus $status): self
    {
        return new self("A booking that is {$status->getLabel()} can no longer be changed.");
    }

    public static function fareReasonRequired(): self
    {
        return new self('Give a reason for changing the fare. It is saved in the activity log.');
    }

    public static function refundTooLarge(int $refundablePence): self
    {
        return new self('The refund is more than was paid. The most you can refund is £'.number_format($refundablePence / 100, 2).'.');
    }
}
