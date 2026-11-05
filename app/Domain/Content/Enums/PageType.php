<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The page types staff can create (admin guide section 13). Each one is a Fabricator layout
 * with the same name, so the design of each type is fixed while its content is editable.
 */
enum PageType: string implements HasColor, HasLabel
{
    case Home = 'home';
    case Section = 'section';     // index page that lists its child pages, e.g. /airports
    case Airport = 'airport';
    case City = 'city';
    case Route = 'route';
    case Tour = 'tour';
    case Service = 'service';
    case Partner = 'partner';     // dedicated hotel partner page
    case Article = 'article';     // news and travel guides
    case Standard = 'standard';   // plain text: about, legal, help

    public function getLabel(): string
    {
        return match ($this) {
            self::Home => 'Home page',
            self::Section => 'Section (lists its pages)',
            self::Airport => 'Airport',
            self::City => 'City',
            self::Route => 'Route',
            self::Tour => 'Tour',
            self::Service => 'Service',
            self::Partner => 'Hotel partner',
            self::Article => 'Article',
            self::Standard => 'Standard page',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Home, self::Section => 'primary',
            self::Airport, self::City => 'info',
            self::Route => 'success',
            self::Tour, self::Service => 'warning',
            default => 'gray',
        };
    }

    /** Which catalogue record this type links to, so prices and details fill in automatically. */
    public function linksTo(): ?string
    {
        return match ($this) {
            self::Route => 'route',
            self::Airport, self::City => 'location',
            self::Partner => 'partner',
            default => null,
        };
    }

    /** schema.org / Open Graph type. */
    public function ogType(): string
    {
        return $this === self::Article ? 'article' : 'website';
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
