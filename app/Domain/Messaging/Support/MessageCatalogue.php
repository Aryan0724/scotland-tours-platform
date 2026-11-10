<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Support;

/**
 * Every automatic message the system can send, so the admin screen can show what each
 * template is for and the seeder can create sensible defaults. Adding a new
 * TemplatedNotification key means adding it here.
 */
final class MessageCatalogue
{
    /** @var array<string, array{name: string, audience: string, when: string}> */
    public const MESSAGES = [
        'booking_confirmed' => ['name' => 'Booking confirmation', 'audience' => 'Customer', 'when' => 'When a booking is confirmed (paid, or pay-later accepted). The PDF confirmation is attached.'],
        'payment_receipt' => ['name' => 'Payment receipt', 'audience' => 'Customer', 'when' => 'When a booking is paid in full: online, by payment link or to the driver. The PDF receipt is attached.'],
        'payment_link' => ['name' => 'Payment link', 'audience' => 'Customer', 'when' => 'When staff send a link for a phone booking.'],
        'trip_reminder' => ['name' => 'Trip reminder', 'audience' => 'Customer', 'when' => 'Before pick-up, at the time set on the template.'],
        'driver_assigned' => ['name' => 'Driver details', 'audience' => 'Customer', 'when' => 'When a driver is assigned.'],
        'driver_on_the_way' => ['name' => 'Driver on the way', 'audience' => 'Customer', 'when' => 'When the driver starts the trip in the app.'],
        'driver_arrived' => ['name' => 'Driver arrived', 'audience' => 'Customer', 'when' => 'When the driver marks arrived.'],
        'booking_changed' => ['name' => 'Booking changed', 'audience' => 'Customer', 'when' => 'When a change to the journey is approved.'],
        'booking_cancelled' => ['name' => 'Booking cancelled', 'audience' => 'Customer', 'when' => 'When a booking is cancelled.'],
        'booking_refunded' => ['name' => 'Refund issued', 'audience' => 'Customer', 'when' => 'When a refund is processed.'],
        'review_request' => ['name' => 'Review request', 'audience' => 'Customer', 'when' => 'Two hours after a completed trip.'],
        'driver_job_assigned' => ['name' => 'New job', 'audience' => 'Driver', 'when' => 'When a trip is given to the driver.'],
        'driver_job_changed' => ['name' => 'Job changed', 'audience' => 'Driver', 'when' => 'When an assigned trip changes.'],
        'driver_job_removed' => ['name' => 'Job removed', 'audience' => 'Driver', 'when' => 'When a trip is unassigned or cancelled.'],
        'document_expiring' => ['name' => 'Document expiring', 'audience' => 'Driver', 'when' => '30 and 7 days before a licence, insurance or MOT expires.'],
        'chat_unread' => ['name' => 'Unread chat message', 'audience' => 'Customer or driver', 'when' => 'A few minutes after a chat message they have not read (text only).'],
        'ticket_received' => ['name' => 'Ticket received', 'audience' => 'Customer', 'when' => 'When a customer reports an issue in the app.'],
        'ticket_reply' => ['name' => 'Ticket reply', 'audience' => 'Customer or driver', 'when' => 'When staff reply to their ticket (not internal notes).'],
    ];

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_map(fn (array $m): string => "{$m['name']} ({$m['audience']})", self::MESSAGES);
    }

    /** Short name for the message log; also covers emails that are not templates (quotations). */
    public static function name(string $key): string
    {
        return self::MESSAGES[$key]['name'] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public static function describe(string $key): string
    {
        return self::MESSAGES[$key]['when'] ?? 'Custom message';
    }
}
