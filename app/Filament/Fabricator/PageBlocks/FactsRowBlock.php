<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Key facts: A row of short facts, such as free waiting time and meeting point. */
final class FactsRowBlock extends PageBlock
{
    protected static string $name = 'facts_row';

    protected static ?string $component = 'site.blocks.facts-row';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Key facts')
            ->schema([
                Repeater::make('items')->schema([
                    TextInput::make('label')->required()->maxLength(30),
                    TextInput::make('value')->required()->maxLength(40),
                ])->columns(2)->minItems(1)->maxItems(5),
            ]);
    }
}
