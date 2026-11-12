<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class JournalBlock extends PageBlock
{
    protected static string $name = 'journal';

    protected static ?string $component = 'site.blocks.journal';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Sovereign Journal & Guides')
            ->schema([
                TextInput::make('heading')->default('Travel Intelligence & Seasonal Guides')->maxLength(120),
                TextInput::make('eyebrow')->default('The Sovereign Journal')->maxLength(60),
                TextInput::make('subtitle')->default('Dispatches from our senior chauffeurs on aviation logistics, golf trips, and Scottish Highland routing.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('title')->required()->maxLength(100),
                    TextInput::make('category')->maxLength(50),
                    FileUpload::make('image')->image()->disk('public')->directory('journal'),
                    TextInput::make('image_url')->maxLength(255),
                    Textarea::make('excerpt')->required()->rows(2)->maxLength(250),
                    TextInput::make('read_time')->maxLength(30),
                    TextInput::make('url')->maxLength(255),
                ])->columns(2)->minItems(2)->maxItems(8)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
    }
}
