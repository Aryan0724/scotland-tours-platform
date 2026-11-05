<?php

declare(strict_types=1);

namespace App\Domain\Crm\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Sales pipeline stages (admin guide section 10). */
enum LeadStage: string implements HasColor, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case FollowUp = 'follow_up';
    case QuotationSent = 'quotation_sent';
    case Converted = 'converted';
    case Lost = 'lost';

    public function isClosed(): bool
    {
        return $this === self::Converted || $this === self::Lost;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::FollowUp => 'Follow-up',
            self::QuotationSent => 'Quotation sent',
            self::Converted => 'Converted',
            self::Lost => 'Lost',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted => 'gray',
            self::FollowUp => 'warning',
            self::QuotationSent => 'primary',
            self::Converted => 'success',
            self::Lost => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
