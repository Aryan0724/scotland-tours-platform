<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "standard": design in resources/views/components/site/layouts/standard.blade.php. */
final class StandardLayout extends Layout
{
    protected static ?string $name = 'standard';

    protected static ?string $component = 'site.layouts.standard';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
