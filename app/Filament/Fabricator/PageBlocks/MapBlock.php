<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class MapBlock extends PageBlock
{
    protected static string $name = 'map';

    protected static ?string $component = 'site.blocks.map';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Scottish Route Map & Hubs')
            ->schema([
                TextInput::make('heading')->default('Scotland Chauffeur & Transfer Network')->maxLength(120),
                TextInput::make('eyebrow')->default('Interactive Network')->maxLength(60),
                TextInput::make('subtitle')->default('Live routes connecting Edinburgh, Glasgow, St Andrews, Gleneagles, Aberdeen and Inverness with fixed fares.')->maxLength(255),
                Repeater::make('hubs')->schema([
                    TextInput::make('name')->required()->maxLength(60),
                    TextInput::make('region')->maxLength(60),
                    TextInput::make('code')->maxLength(10),
                    TextInput::make('transfer_time')->maxLength(40),
                    TextInput::make('from_price')->maxLength(40),
                    TextInput::make('tagline')->maxLength(120),
                    TextInput::make('url')->maxLength(255),
                ])->columns(2)->minItems(2)->maxItems(10)->collapsible()->itemLabel(fn (array $state): ?string => $state['name'] ?? null),
            ]);
    }
}
