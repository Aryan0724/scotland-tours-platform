<?php

declare(strict_types=1);

namespace App\Domain\Operations\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A driver moved or their status changed. Sent straight to the operations centre over
 * Reverb (not queued: a position is only useful while it is fresh).
 */
final class DriverPresenceUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /** @param array<string, mixed> $snapshot */
    public function __construct(public readonly array $snapshot) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('operations');
    }

    public function broadcastAs(): string
    {
        return 'driver.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->snapshot;
    }
}
