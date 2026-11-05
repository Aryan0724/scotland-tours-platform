<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Fabricator\BlockFields;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Call to action: A dark band with a heading and buttons, usually at the end of a page. */
final class CtaBlock extends PageBlock
{
    protected static string $name = 'cta';

    protected static ?string $component = 'site.blocks.cta';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Call to action')
            ->schema([
                TextInput::make('heading')->required()->maxLength(120),
                Textarea::make('text')->rows(2)->maxLength(300),
                ...BlockFields::button('button', 'Request a quote'),
                Toggle::make('show_phone')->label('Show the phone number as a second button')->default(true),
            ]);
    }
}
