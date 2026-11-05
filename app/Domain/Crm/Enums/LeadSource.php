<?php

declare(strict_types=1);

namespace App\Domain\Crm\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadSource: string implements HasColor, HasLabel
{
    case Website = 'website';
    case WhatsApp = 'whatsapp';
    case Phone = 'phone';
    case Email = 'email';
    case GoogleAds = 'google_ads';
    case MetaAds = 'meta_ads';
    case Referral = 'referral';
    case Partner = 'partner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Website => 'Website form',
            self::WhatsApp => 'WhatsApp',
            self::Phone => 'Phone call',
            self::Email => 'Email',
            self::GoogleAds => 'Google Ads',
            self::MetaAds => 'Meta Ads',
            self::Referral => 'Referral',
            self::Partner => 'Partner',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Website => 'info',
            self::WhatsApp => 'success',
            self::Phone => 'gray',
            self::Email => 'gray',
            self::GoogleAds => 'warning',
            self::MetaAds => 'warning',
            self::Referral => 'gray',
            self::Partner => 'success',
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
