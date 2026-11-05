<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Reviews: Published reviews from Website › Reviews. Only real reviews are shown. */
final class ReviewsBlock extends PageBlock
{
    protected static string $name = 'reviews';

    protected static ?string $component = 'site.blocks.reviews';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Reviews')
            ->schema([
                TextInput::make('heading')->default('What our passengers say')->maxLength(120),
                Grid::make(2)->schema([
                    Select::make('count')->label('How many')->options([3 => '3', 6 => '6', 9 => '9'])->default(3),
                    Select::make('minimum_rating')->label('Lowest rating to show')->options([5 => '5 stars', 4 => '4 stars and up', 1 => 'All'])->default(4),
                ]),
            ]);
    }
}
