<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Auth\Permission;
use Illuminate\Support\Facades\Broadcast;

// Live driver positions and status for the operations centre: dispatch staff only.
Broadcast::channel('operations', static fn (User $user): bool => $user->is_active && $user->can(Permission::BookingsAssignDriver));
