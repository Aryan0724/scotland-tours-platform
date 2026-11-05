<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "route": design in resources/views/components/site/layouts/route.blade.php. */
final class RouteLayout extends Layout
{
    protected static ?string $name = 'route';

    protected static ?string $component = 'site.layouts.route';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
