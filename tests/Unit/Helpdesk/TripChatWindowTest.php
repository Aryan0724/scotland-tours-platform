<?php

declare(strict_types=1);

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Helpdesk\Rules\TripChatWindow;

$now = new DateTimeImmutable('2026-11-10 18:00:00');

it('is closed until the driver accepts', function (BookingStatus $status) use ($now): void {
    expect((new TripChatWindow(6))->isOpen($status, null, $now))->toBeFalse();
})->with([BookingStatus::Pending, BookingStatus::Confirmed, BookingStatus::Assigned]);

it('is open from acceptance until drop-off', function (BookingStatus $status) use ($now): void {
    expect((new TripChatWindow(6))->isOpen($status, null, $now))->toBeTrue();
})->with([BookingStatus::Accepted, BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress]);

it('stays open for the set hours after drop-off', function () use ($now): void {
    $window = new TripChatWindow(6);

    expect($window->isOpen(BookingStatus::Completed, $now->modify('-5 hours 59 minutes'), $now))->toBeTrue()
        ->and($window->isOpen(BookingStatus::Completed, $now->modify('-6 hours -1 minute'), $now))->toBeFalse()
        ->and((new TripChatWindow(0))->isOpen(BookingStatus::Completed, $now, $now))->toBeFalse();
});

it('is closed for cancelled and refunded trips', function (BookingStatus $status) use ($now): void {
    expect((new TripChatWindow(6))->isOpen($status, $now, $now))->toBeFalse();
})->with([BookingStatus::Cancelled, BookingStatus::Refunded]);

it('explains why the chat is closed', function (): void {
    $window = new TripChatWindow(6);

    expect($window->closedReason(BookingStatus::Assigned))->toContain('accepted')
        ->and($window->closedReason(BookingStatus::Completed))->toContain('closed');
});
