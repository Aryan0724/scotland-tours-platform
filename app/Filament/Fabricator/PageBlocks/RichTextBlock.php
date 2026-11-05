<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\RichEditor;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Text: Headings, paragraphs, lists and links. */
final class RichTextBlock extends PageBlock
{
    protected static string $name = 'rich_text';

    protected static ?string $component = 'site.blocks.rich-text';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Text')
            ->schema([
                RichEditor::make('body')->required()
                    ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList', 'blockquote'], ['undo', 'redo']]),
            ]);
    }
}
