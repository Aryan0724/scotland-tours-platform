<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class GalleryBlock extends PageBlock
{
    protected static string $name = 'gallery';

    protected static ?string $component = 'site.blocks.gallery';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Editorial Gallery')
            ->schema([
                TextInput::make('heading')->default('Across City, Loch & Aviation Apron')->maxLength(120),
                TextInput::make('eyebrow')->default('Photographic Dossier')->maxLength(60),
                TextInput::make('subtitle')->default('Real moments captured across our Edinburgh headquarters, Scottish Highlands expeditions, and castle ceremonies.')->maxLength(255),
                Repeater::make('items')->schema([
                    FileUpload::make('image')->image()->disk('public')->directory('gallery'),
                    TextInput::make('image_url')->label('Or static image path (e.g. images/editorial/...)'),
                    TextInput::make('title')->required()->maxLength(80),
                    TextInput::make('caption')->maxLength(120),
                    TextInput::make('link_url')->maxLength(255),
                ])->columns(1)->minItems(2)->maxItems(12)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
    }
}
