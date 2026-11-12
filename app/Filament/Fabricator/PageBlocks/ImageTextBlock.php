<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Fabricator\BlockFields;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Picture and text: A picture beside a block of text. */
final class ImageTextBlock extends PageBlock
{
    protected static string $name = 'image_text';

    protected static ?string $component = 'site.blocks.image-text';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Picture and text')
            ->schema([
                TextInput::make('heading')->maxLength(120),
                TextInput::make('eyebrow')->maxLength(60),
                TextInput::make('badge')->maxLength(40),
                RichEditor::make('body')->toolbarButtons([['bold', 'italic', 'link'], ['h3', 'bulletList', 'orderedList']])->required(),
                ...BlockFields::picture(),
                Select::make('image_side')->label('Picture on the')->options(['left' => 'Left', 'right' => 'Right'])->default('left'),
                TextInput::make('button_label')->maxLength(40),
                TextInput::make('button_url')->maxLength(255),
            ]);
    }
}
