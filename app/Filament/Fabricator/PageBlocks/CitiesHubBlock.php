<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class CitiesHubBlock extends PageBlock
{
    protected static string $name = 'cities_hub';

    protected static ?string $component = 'site.blocks.cities-hub';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Scottish Cities & Destinations Hub')
            ->schema([
                TextInput::make('heading')->default('Explore Our Scottish Cities & Resorts')->maxLength(120),
                TextInput::make('eyebrow')->default('Destinations Covered')->maxLength(60),
                TextInput::make('subtitle')->default('Dedicated city-to-city chauffeur intelligence across the Lowlands, East Coast, and Highlands.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('name')->required()->maxLength(60),
                    TextInput::make('region')->maxLength(60),
                    FileUpload::make('image')->image()->disk('public')->directory('cities'),
                    TextInput::make('image_url')->maxLength(255),
                    TextInput::make('transfer_time')->maxLength(40),
                    TextInput::make('from_price')->maxLength(40),
                    TextInput::make('url')->maxLength(255),
                ])->columns(2)->minItems(2)->maxItems(8)->collapsible()->itemLabel(fn (array $state): ?string => $state['name'] ?? null),
            ]);
    }
}

