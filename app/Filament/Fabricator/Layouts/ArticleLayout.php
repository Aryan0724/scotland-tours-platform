<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\Layouts;

use App\Domain\Content\Enums\PageType;
use Z3d0X\FilamentFabricator\Layouts\Layout;

/** Page type "article": design in resources/views/components/site/layouts/article.blade.php. */
final class ArticleLayout extends Layout
{
    protected static ?string $name = 'article';

    protected static ?string $component = 'site.layouts.article';

    public static function getLabel(): string
    {
        return PageType::from(static::$name)->getLabel();
    }
}
