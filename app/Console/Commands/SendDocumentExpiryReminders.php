<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Fleet\Models\Document;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Models\User;
use App\Settings\NotificationSettings;
use App\Support\Auth\Permission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Daily: reminds drivers and the operations team about documents expiring in 30 and
 * 7 days (configurable). Expired documents automatically stop new assignments
 * (see DispatchCheck); this command makes sure people hear about it first.
 */
final class SendDocumentExpiryReminders extends Command
{
    protected $signature = 'fleet:document-reminders';

    protected $description = 'Send reminders for driver and vehicle documents that are about to expire';

    public function handle(NotificationSettings $settings): int
    {
        $sent = 0;
        $staff = User::permission(Permission::FleetManage)->where('is_active', true)->get();

        foreach ($settings->document_reminder_days as $days) {
            $column = $days <= 7 ? 'reminder_7_sent_at' : 'reminder_30_sent_at';

            Document::query()
                ->with('documentable')
                ->whereNull($column)
                ->whereDate('expires_on', '<=', now()->addDays($days))
                ->whereDate('expires_on', '>=', now())
                ->chunkById(100, function ($documents) use ($column, $days, $staff, &$sent): void {
                    foreach ($documents as $document) {
                        /** @var Document $document */
                        $owner = $document->documentable;
                        $label = $owner instanceof Driver ? $owner->name : ($owner instanceof Vehicle ? $owner->label() : 'Unknown');
                        $when = $document->expires_on?->format('j M Y');

                        $driver = $owner instanceof Driver ? $owner : ($owner instanceof Vehicle ? $owner->driver : null);
                        $driver?->notify(new TemplatedNotification('document_expiring', null, [
                            'document' => $document->type->getLabel(),
                            'expires_on' => $when,
                        ]));

                        Notification::send($staff, new StaffAlert(
                            "{$document->type->getLabel()} expires in {$days} days or less",
                            "{$label}: expires {$when}. Upload the renewed document to keep them on the rota.",
                            null,
                            $days <= 7 ? 'danger' : 'warning',
                        ));

                        $document->forceFill([$column => now()])->save();
                        $sent++;
                    }
                });
        }

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
