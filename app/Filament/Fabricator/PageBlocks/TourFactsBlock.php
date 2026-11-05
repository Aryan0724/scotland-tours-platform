<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Tour facts: Duration, area and price for a tour. Also used when the tour is listed elsewhere. */
final class TourFactsBlock extends PageBlock
{
    protected static string $name = 'tour_facts';

    protected static ?string $component = 'site.blocks.tour-facts';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Tour facts')
            ->schema([
                Grid::make(3)->schema([
                    TextInput::make('duration')->placeholder('Full day, bespoke')->maxLength(40),
                    TextInput::make('area')->label('Where')->placeholder('Central Belt to Inverness')->maxLength(80),
                    TextInput::make('price_label')->label('Price')->placeholder('from £495')->maxLength(40),
                ]),
                TagsInput::make('highlights')->placeholder('Add a highlight')->helperText('Press Enter after each one.'),
            ]);
    }
}
