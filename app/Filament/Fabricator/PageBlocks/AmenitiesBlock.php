<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class AmenitiesBlock extends PageBlock
{
    protected static string $name = 'amenities';

    protected static ?string $component = 'site.blocks.amenities';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('In-Cabin Amenities & Hospitality')
            ->schema([
                TextInput::make('heading')->default('Curated Details Inside Every Vehicle')->maxLength(120),
                TextInput::make('eyebrow')->default('In-Cabin Hospitality')->maxLength(60),
                TextInput::make('subtitle')->default('Thoughtful physical touches that turn transit hours into restorative calm.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('icon')->default('check')->maxLength(30),
                    TextInput::make('title')->required()->maxLength(60),
                    TextInput::make('desc')->required()->maxLength(200),
                ])->columns(1)->minItems(2)->maxItems(8)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
    }
}

