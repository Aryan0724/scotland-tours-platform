<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "city": design in resources/views/components/site/layouts/city.blade.php. */
final class CityLayout extends Layout
{
    protected static ?string $name = 'city';

    protected static ?string $component = 'site.layouts.city';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
