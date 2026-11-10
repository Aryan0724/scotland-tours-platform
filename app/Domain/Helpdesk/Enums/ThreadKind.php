<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** What a chat is about. */
enum ThreadKind: string implements HasColor, HasLabel
{
    /** Customer and driver about one booking; the office can read and join. */
    case Trip = 'trip';

    /** A customer and the office. */
    case CustomerSupport = 'customer_support';

    /** A driver and the office. */
    case DriverSupport = 'driver_support';

    public function getLabel(): string
    {
        return match ($this) {
            self::Trip => 'Trip chat',
            self::CustomerSupport => 'Customer',
            self::DriverSupport => 'Driver',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Trip => 'gray',
            self::CustomerSupport => 'info',
            self::DriverSupport => 'warning',
        };
    }

    /** Support chats wait for the office to answer; trip chats are between customer and driver. */
    public function needsOfficeReply(): bool
    {
        return $this !== self::Trip;
    }
}
