<?php

declare(strict_types=1);

namespace App\Domain\Crm\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadActivityType: string implements HasColor, HasLabel
{
    case Call = 'call';
    case Email = 'email';
    case WhatsApp = 'whatsapp';
    case Meeting = 'meeting';
    case Note = 'note';
    case StageChange = 'stage_change';

    public function getLabel(): string
    {
        return match ($this) {
            self::Call => 'Call',
            self::Email => 'Email',
            self::WhatsApp => 'WhatsApp',
            self::Meeting => 'Meeting',
            self::Note => 'Note',
            self::StageChange => 'Stage change',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Call => 'info',
            self::Email => 'info',
            self::WhatsApp => 'success',
            self::Meeting => 'warning',
            self::Note => 'gray',
            self::StageChange => 'gray',
        };
    }

    /** @return array<string, string> value => label, for selects */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
