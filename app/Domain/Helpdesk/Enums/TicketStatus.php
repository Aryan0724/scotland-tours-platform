<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Enums;

use Coderflex\LaravelTicket\Enums\Status;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** coderflex/laravel-ticket's statuses, with labels and colours for the admin panel. */
enum TicketStatus: string implements HasColor, HasLabel
{
    case Open = Status::OPEN->value;
    case Closed = Status::CLOSED->value;
    case Archived = Status::ARCHIVED->value;

    public function getLabel(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
            self::Archived => 'Archived',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Closed => 'success',
            self::Archived => 'gray',
        };
    }
}
