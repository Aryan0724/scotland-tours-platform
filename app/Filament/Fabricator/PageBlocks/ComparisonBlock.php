<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class ComparisonBlock extends PageBlock
{
    protected static string $name = 'comparison';

    protected static ?string $component = 'site.blocks.comparison';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Scotland Tours vs Standard Comparison')
            ->schema([
                TextInput::make('heading')->default('Scotland Tours vs Standard Taxi & App Hailing')->maxLength(120),
                TextInput::make('eyebrow')->default('Service Benchmark')->maxLength(60),
                TextInput::make('subtitle')->default('Why discerning travellers, diplomatic missions, and five-star concierges refuse standard app taxis.')->maxLength(255),
                Repeater::make('rows')->schema([
                    TextInput::make('criterion')->required()->maxLength(60),
                    TextInput::make('sovereign')->required()->maxLength(100),
                    TextInput::make('standard')->required()->maxLength(100),
                ])->columns(3)->minItems(2)->maxItems(10)->collapsible()->itemLabel(fn (array $state): ?string => $state['criterion'] ?? null),
            ]);
    }
}
