<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Models\User;
use App\Support\Auth\Permission;

/** Permissions follow the access table in the admin guide (section 2); the owner can change them per role. */
final class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::BookingsView);
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::BookingsCreate);
    }

    public function update(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsUpdate) || $user->can(Permission::BookingsUpdateLimited);
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsDelete);
    }

    public function restore(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsDelete);
    }

    public function forceDelete(User $user, Booking $booking): bool
    {
        return false;
    }

    /** Full edit (journey, vehicle, extras); limited editors can only change notes and contact details. */
    public function updateJourney(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsUpdate) && $booking->status->isEditable();
    }

    public function assignDriver(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsAssignDriver)
            && in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Assigned, BookingStatus::Accepted], true);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsCancel) && $booking->status->canTransitionTo(BookingStatus::Cancelled);
    }

    public function requestCancellation(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsRequestCancellation) && $booking->status->canTransitionTo(BookingStatus::Cancelled);
    }

    public function refund(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsRefund) && $booking->refundablePence() > 0;
    }

    public function changeFare(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsChangeFare) && ! $booking->isReturnLeg() && $booking->status->isActive();
    }

    public function approveChanges(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsApproveChanges) || $user->can(Permission::BookingsUpdate);
    }

    public function sendPaymentLink(User $user, Booking $booking): bool
    {
        return $user->can(Permission::BookingsUpdate)
            && ! $booking->isReturnLeg()
            && ! in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Refunded], true)
            && $booking->balancePence() > 0;
    }
}
