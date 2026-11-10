<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Support;

use App\Domain\Messaging\Notifications\StaffAlert;
use App\Models\User;
use App\Support\Auth\Permission;
use Illuminate\Support\Facades\Notification;

/** Alerts (bell, and email for staff who opt in) to everyone who looks after chats and tickets. */
final class StaffAlerts
{
    public function notify(StaffAlert $alert): void
    {
        $staff = User::permission(Permission::HelpdeskView)->where('is_active', true)->get();

        Notification::send($staff, $alert);
    }
}
