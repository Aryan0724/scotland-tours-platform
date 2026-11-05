<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "home": design in resources/views/components/site/layouts/home.blade.php. */
final class HomeLayout extends Layout
{
    protected static ?string $name = 'home';

    protected static ?string $component = 'site.layouts.home';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
