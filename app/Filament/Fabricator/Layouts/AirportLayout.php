<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "airport": design in resources/views/components/site/layouts/airport.blade.php. */
final class AirportLayout extends Layout
{
    protected static ?string $name = 'airport';

    protected static ?string $component = 'site.layouts.airport';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
