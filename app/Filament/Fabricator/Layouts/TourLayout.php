<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "tour": design in resources/views/components/site/layouts/tour.blade.php. */
final class TourLayout extends Layout
{
    protected static ?string $name = 'tour';

    protected static ?string $component = 'site.layouts.tour';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
