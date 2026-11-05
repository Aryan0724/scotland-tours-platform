<?php

declare(strict_types=1);

namespace App\Support\Site;

use Filament\Forms\Components\RichEditor\RichContentRenderer;

/** Renders rich text from the page builder as safe HTML (Filament's renderer sanitises it). */
final class RichText
{
    /** @param string|array<string, mixed>|null $content */
    public static function render(string|array|null $content): string
    {
        if (blank($content)) {
            return '';
        }

        return RichContentRenderer::make($content)->toHtml();
    }
}
