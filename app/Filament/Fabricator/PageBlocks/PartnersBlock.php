<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class PartnersBlock extends PageBlock
{
    protected static string $name = 'partners';

    protected static ?string $component = 'site.blocks.partners';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Partner Hotels & Five-Star Estates')
            ->schema([
                TextInput::make('heading')->default('Direct Door-to-Concierge Estate Coverage')->maxLength(120),
                TextInput::make('eyebrow')->default('Concierge Partnerships')->maxLength(60),
                TextInput::make('subtitle')->default('We maintain daily relationships with Scotland’s finest five-star hotels, castle estates, and sporting resorts.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('name')->required()->maxLength(60),
                    TextInput::make('location')->maxLength(80),
                    TextInput::make('url')->maxLength(255),
                ])->columns(2)->minItems(2)->maxItems(12)->collapsible()->itemLabel(fn(array $state): ?string => $state['name'] ?? null),
            ]);
    }
}

