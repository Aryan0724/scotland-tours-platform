<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Steps: A numbered checklist, such as what happens on arrival. */
final class StepsBlock extends PageBlock
{
    protected static string $name = 'steps';

    protected static ?string $component = 'site.blocks.steps';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Steps')
            ->schema([
                TextInput::make('heading')->default('Arrival checklist')->maxLength(120),
                Repeater::make('items')->schema([
                    TextInput::make('title')->required()->maxLength(80),
                    TextInput::make('text')->maxLength(200),
                ])->minItems(1)->maxItems(8)->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
    }
}
