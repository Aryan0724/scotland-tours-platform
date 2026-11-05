<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "section": design in resources/views/components/site/layouts/section.blade.php. */
final class SectionLayout extends Layout
{
    protected static ?string $name = 'section';

    protected static ?string $component = 'site.layouts.section';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
