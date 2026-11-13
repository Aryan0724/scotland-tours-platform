<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MessageChannel: string implements HasColor, HasLabel
{
    case Mail = 'mail';
    case Sms = 'sms';
    case WhatsApp = 'whatsapp';
    case Push = 'push';

    public function getLabel(): string
    {
        return match ($this) {
            self::Mail => 'Email',
            self::Sms => 'SMS',
            self::WhatsApp => 'WhatsApp',
            self::Push => 'Push',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Mail => 'info',
            self::Sms => 'success',
            self::WhatsApp => 'success',
            self::Push => 'warning',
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
