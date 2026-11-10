<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Enums;

use Coderflex\LaravelTicket\Enums\Priority;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** coderflex/laravel-ticket's priorities, with labels and colours for the admin panel. */
enum TicketPriority: string implements HasColor, HasLabel
{
    case Low = Priority::LOW->value;
    case Normal = Priority::NORMAL->value;
    case High = Priority::HIGH->value;

    public function getLabel(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Normal => 'Normal',
            self::High => 'High',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Low => 'gray',
            self::Normal => 'info',
            self::High => 'danger',
        };
    }

    /** Form fields give back either the enum (Filament enum options) or its value. */
    public static function of(self|string $value): self
    {
        return $value instanceof self ? $value : self::from($value);
    }
}
