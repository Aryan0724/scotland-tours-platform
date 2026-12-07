<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Listeners;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Events\BookingCancelled;
use App\Domain\Booking\Events\BookingChanged;
use App\Domain\Booking\Events\BookingChangeRequested;
use App\Domain\Booking\Events\BookingCompleted;
use App\Domain\Booking\Events\BookingConfirmed;
use App\Domain\Booking\Events\BookingCreated;
use App\Domain\Booking\Events\BookingPaid;
use App\Domain\Booking\Events\BookingRefunded;
use App\Domain\Booking\Events\BookingStatusChanged;
use App\Domain\Booking\Events\DriverAssigned;
use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Events\LeadCaptured;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Domain\Partner\Actions\RecordPartnerCommission;
use App\Domain\Pricing\Engine\Money;
use App\Models\User;
use App\Settings\NotificationSettings;
use App\Support\Auth\Permission;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Notification;

/**
 * Sends the automatic messages from the admin guide (section 12) in response to
 * booking and CRM events. Wording comes from the editable templates; each message can
 * be switched off there. Notifications are queued, so none of this slows a request.
 */
final readonly class BookingMessages
{
    public function __construct(
        private NotificationSettings $settings,
        private RecordPartnerCommission $commission,
    ) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(BookingCreated::class, [self::class, 'onCreated']);
        $events->listen(BookingConfirmed::class, [self::class, 'onConfirmed']);
        $events->listen(BookingPaid::class, [self::class, 'onPaid']);
        $events->listen(DriverAssigned::class, [self::class, 'onDriverAssigned']);
        $events->listen(BookingStatusChanged::class, [self::class, 'onStatusChanged']);
        $events->listen(BookingCompleted::class, [self::class, 'onCompleted']);
        $events->listen(BookingCancelled::class, [self::class, 'onCancelled']);
        $events->listen(BookingRefunded::class, [self::class, 'onRefunded']);
        $events->listen(BookingChanged::class, [self::class, 'onChanged']);
        $events->listen(BookingChangeRequested::class, [self::class, 'onChangeRequested']);
        $events->listen(LeadCaptured::class, [self::class, 'onLeadCaptured']);
    }

    public function onCreated(BookingCreated $event): void
    {
        if (! $this->settings->alert_on_new_booking || $event->booking->isReturnLeg()) {
            return;
        }

        $b = $event->booking;
        $this->alertStaff(Permission::BookingsAssignDriver, new StaffAlert(
            "New booking {$b->reference}",
            "{$b->pickup_at->format('D j M, H:i')} · {$b->journeyLabel()} · ".Money::pence($b->total_pence)->format(),
            $this->adminUrl($b),
        ));
    }

    public function onConfirmed(BookingConfirmed $event): void
    {
        $b = $event->booking;
        if ($b->isReturnLeg()) {
            return;
        }

        $b->customer->notify(new TemplatedNotification('booking_confirmed', $b));
    }

    /** Paid in full, however it was paid: the customer gets their receipt with the PDF attached. */
    public function onPaid(BookingPaid $event): void
    {
        $b = $event->booking;
        if ($b->isReturnLeg()) {
            return;
        }

        $b->customer->notify(new TemplatedNotification('payment_receipt', $b));
    }

    public function onDriverAssigned(DriverAssigned $event): void
    {
        $b = $event->booking;
        $b->driver?->notify(new TemplatedNotification('driver_job_assigned', $b));
        $b->customer->notify(new TemplatedNotification('driver_assigned', $b));

        if ($event->previousDriverId !== null && $event->previousDriverId !== $b->driver_id) {
            Driver::query()->find($event->previousDriverId)?->notify(new TemplatedNotification('driver_job_removed', $b));
        }
    }

    public function onStatusChanged(BookingStatusChanged $event): void
    {
        $key = match ($event->to) {
            BookingStatus::OnTheWay => 'driver_on_the_way',
            BookingStatus::Arrived => 'driver_arrived',
            default => null,
        };

        if ($key !== null) {
            $event->booking->customer->notify(new TemplatedNotification($key, $event->booking));
        }

        // A driver declined, or was taken off the job: it needs a driver again.
        // Skip if a new driver was already assigned in the same transaction (reassignment).
        if ($event->to === BookingStatus::Confirmed && $event->from->hasDriver()) {
            $b = $event->booking->fresh();
            if ($b !== null && $b->driver_id === null && $b->status === BookingStatus::Confirmed) {
                if ($event->from === BookingStatus::Assigned) {
                    $this->alertStaff(Permission::BookingsAssignDriver, new StaffAlert(
                        "Driver declined {$b->reference}",
                        'The job needs a driver again.',
                        $this->adminUrl($b),
                        'warning',
                    ));
                } else {
                    $this->alertStaff(Permission::BookingsAssignDriver, new StaffAlert(
                        "{$b->reference} needs a driver again",
                        "{$b->pickup_at->format('D j M, H:i')} · {$b->journeyLabel()}",
                        $this->adminUrl($b),
                    ));
                }
            }
        }
    }

    public function onCompleted(BookingCompleted $event): void
    {
        $b = $event->booking;
        $this->commission->handle($b);

        if (! $b->isReturnLeg() || $b->outward?->status === BookingStatus::Completed) {
            $b->customer->notify((new TemplatedNotification('review_request', $b))->delay(now()->addHours(2)));
        }
    }

    public function onCancelled(BookingCancelled $event): void
    {
        $b = $event->booking;
        if (! $b->isReturnLeg() || $b->outward()->value('status') !== BookingStatus::Cancelled->value) {
            $b->customer->notify(new TemplatedNotification('booking_cancelled', $b));
        }
        $b->driver?->notify(new TemplatedNotification('driver_job_removed', $b));
    }

    public function onRefunded(BookingRefunded $event): void
    {
        $event->booking->customer->notify(new TemplatedNotification('booking_refunded', $event->booking, [
            'refund_amount' => Money::pence($event->amountPence)->format(),
        ]));
    }

    public function onChanged(BookingChanged $event): void
    {
        $event->booking->customer->notify(new TemplatedNotification('booking_changed', $event->booking));
        $event->booking->driver?->notify(new TemplatedNotification('driver_job_changed', $event->booking));
    }

    public function onChangeRequested(BookingChangeRequested $event): void
    {
        $request = $event->changeRequest->loadMissing('booking.customer');
        $b = $request->booking;

        $summary = implode(', ', array_map(
            static fn (string|int $field): string => str_replace('_', ' ', (string) $field),
            array_keys($request->changes),
        ));

        $fare = $request->new_total_pence !== null
            ? ' · New fare: '.Money::pence($request->new_total_pence)->format()
            : '';

        $this->alertStaff([Permission::BookingsApproveChanges, Permission::BookingsUpdate], new StaffAlert(
            "Change request on {$b->reference}",
            ucfirst($request->requested_by)." requested changes ({$summary}){$fare}",
            $this->adminUrl($b),
            'warning',
        ));
    }

    public function onLeadCaptured(LeadCaptured $event): void
    {
        if (! $this->settings->alert_on_new_lead) {
            return;
        }

        $lead = $event->lead;
        $alert = new StaffAlert(
            "New lead: {$lead->name}",
            $lead->source->getLabel().($lead->service ? ' · '.$lead->service->getLabel() : ''),
            url('/admin/leads/'.$lead->id),
        );

        $lead->assignee !== null
            ? $lead->assignee->notify($alert)
            : $this->alertStaff(Permission::CrmManage, $alert);
    }

    /** @param  string|list<string>  $permissions */
    private function alertStaff(string|array $permissions, StaffAlert $alert): void
    {
        $staff = User::permission($permissions)->where('is_active', true)->get();
        Notification::send($staff, $alert);

        foreach ($this->settings->alert_emails as $email) {
            Notification::route('mail', $email)->notify($alert);
        }
    }

    private function adminUrl(Booking $booking): string
    {
        return url('/admin/bookings/'.$booking->id);
    }
}
