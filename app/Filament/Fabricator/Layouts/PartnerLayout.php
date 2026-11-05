<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "partner": design in resources/views/components/site/layouts/partner.blade.php. */
final class PartnerLayout extends Layout
{
    protected static ?string $name = 'partner';

    protected static ?string $component = 'site.layouts.partner';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
