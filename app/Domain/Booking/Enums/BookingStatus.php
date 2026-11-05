<?php

declare(strict_types=1);

namespace App\Domain\Booking\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Booking lifecycle (admin guide section 5). Transitions are enforced here so that the
 * admin panel, the driver app and the customer API can never move a booking illegally.
 */
enum BookingStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case OnTheWay = 'on_the_way';
    case Arrived = 'arrived';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Assigned, self::Cancelled],
            self::Assigned => [self::Accepted, self::Confirmed, self::Cancelled],
            self::Accepted => [self::OnTheWay, self::Confirmed, self::Cancelled],
            self::OnTheWay => [self::Arrived, self::Cancelled],
            self::Arrived => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Completed],
            self::Completed => [self::Refunded],
            self::Cancelled => [self::Refunded],
            self::Refunded => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /** Status updates a driver may make from the driver app. */
    public function driverMayMoveTo(self $next): bool
    {
        $driverMoves = [
            self::Assigned->value => [self::Accepted, self::Confirmed], // accept or decline
            self::Accepted->value => [self::OnTheWay],
            self::OnTheWay->value => [self::Arrived],
            self::Arrived->value => [self::InProgress],
            self::InProgress->value => [self::Completed],
        ];

        return in_array($next, $driverMoves[$this->value] ?? [], true);
    }

    public function isActive(): bool
    {
        return ! in_array($this, [self::Completed, self::Cancelled, self::Refunded], true);
    }

    public function needsDriver(): bool
    {
        return $this === self::Confirmed;
    }

    public function hasDriver(): bool
    {
        return in_array($this, [self::Assigned, self::Accepted, self::OnTheWay, self::Arrived, self::InProgress, self::Completed], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::Assigned, self::Accepted], true);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Assigned => 'Assigned',
            self::Accepted => 'Accepted',
            self::OnTheWay => 'On the way',
            self::Arrived => 'Arrived',
            self::InProgress => 'In progress',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'danger', // needs a driver
            self::Assigned, self::Accepted => 'info',
            self::OnTheWay, self::Arrived, self::InProgress => 'primary',
            self::Completed => 'success',
            self::Cancelled, self::Refunded => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
