<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "service": design in resources/views/components/site/layouts/service.blade.php. */
final class ServiceLayout extends Layout
{
    protected static ?string $name = 'service';

    protected static ?string $component = 'site.layouts.service';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
