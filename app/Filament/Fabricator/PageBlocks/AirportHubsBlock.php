<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class AirportHubsBlock extends PageBlock
{
    protected static string $name = 'airport_hubs';

    protected static ?string $component = 'site.blocks.airport-hubs';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Scottish Airport Hubs')
            ->schema([
                TextInput::make('heading')->default('Commercial Terminals & Private FBOs')->maxLength(120),
                TextInput::make('eyebrow')->default('Aviation Gateways')->maxLength(60),
                TextInput::make('subtitle')->default('Select your arrival airport for terminal meeting guides and live transfer tables.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('code')->required()->maxLength(10),
                    TextInput::make('name')->required()->maxLength(60),
                    TextInput::make('subtitle')->maxLength(80),
                    TextInput::make('from_price')->maxLength(30),
                    TextInput::make('url')->maxLength(255),
                ])->columns(2)->minItems(2)->maxItems(8)->collapsible()->itemLabel(fn (array $state): ?string => $state['name'] ?? null),
            ]);
    }
}

