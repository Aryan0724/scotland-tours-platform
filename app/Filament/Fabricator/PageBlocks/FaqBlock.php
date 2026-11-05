<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Questions and answers: Expandable questions. Search engines can show these in results. */
final class FaqBlock extends PageBlock
{
    protected static string $name = 'faq';

    protected static ?string $component = 'site.blocks.faq';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Questions and answers')
            ->schema([
                TextInput::make('heading')->default('Good to know')->maxLength(120),
                Repeater::make('items')->schema([
                    TextInput::make('question')->required()->maxLength(200),
                    Textarea::make('answer')->rows(3)->required()->maxLength(1500),
                ])->minItems(1)->collapsible()->itemLabel(fn (array $state): ?string => $state['question'] ?? null),
            ]);
    }
}
