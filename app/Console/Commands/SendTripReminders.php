<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Models\User;
use App\Settings\BookingSettings;
use App\Settings\NotificationSettings;
use App\Support\Auth\Permission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Every 15 minutes: sends the customer's pre-journey reminder, and alerts the
 * booking desk about jobs that are getting close and still have no driver.
 */
final class SendTripReminders extends Command
{
    protected $signature = 'bookings:reminders';

    protected $description = 'Send trip reminders and alert staff about unassigned jobs';

    public function handle(BookingSettings $booking, NotificationSettings $notifications): int
    {
        $reminders = 0;
        Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Assigned, BookingStatus::Accepted])
            ->whereNull('reminder_sent_at')
            ->whereBetween('pickup_at', [now(), now()->addHours($booking->reminder_hours_before)])
            ->with('customer')
            ->chunkById(100, function ($bookings) use (&$reminders): void {
                foreach ($bookings as $b) {
                    $b->customer->notify(new TemplatedNotification('trip_reminder', $b));
                    $b->forceFill(['reminder_sent_at' => now()])->save();
                    $reminders++;
                }
            });

        $alerts = 0;
        if ($notifications->alert_on_unassigned_job) {
            $staff = User::permission(Permission::BookingsAssignDriver)->where('is_active', true)->get();

            Booking::query()
                ->needsDriver()
                ->whereNull('unassigned_alert_sent_at')
                ->whereBetween('pickup_at', [now(), now()->addHours($notifications->unassigned_alert_hours_before)])
                ->chunkById(100, function ($bookings) use ($staff, &$alerts): void {
                    foreach ($bookings as $b) {
                        Notification::send($staff, new StaffAlert(
                            "No driver yet: {$b->reference}",
                            "Pick-up {$b->pickup_at->format('D j M, H:i')} · {$b->journeyLabel()}",
                            url('/admin/dispatch'),
                            'danger',
                        ));
                        $b->forceFill(['unassigned_alert_sent_at' => now()])->save();
                        $alerts++;
                    }
                });
        }

        $this->info("Sent {$reminders} reminders and {$alerts} unassigned-job alerts.");

        return self::SUCCESS;
    }
}
