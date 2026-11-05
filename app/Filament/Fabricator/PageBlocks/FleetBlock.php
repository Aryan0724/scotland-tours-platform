<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Fabricator\BlockFields;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Fleet: Your cars, with photos and what they carry. */
final class FleetBlock extends PageBlock
{
    protected static string $name = 'fleet';

    protected static ?string $component = 'site.blocks.fleet';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Fleet')
            ->schema([
                TextInput::make('heading')->default('Our fleet')->maxLength(120),
                Textarea::make('intro')->rows(2)->maxLength(300),
                Repeater::make('items')->schema([
                    TextInput::make('title')->label('Car')->required()->maxLength(80),
                    ...BlockFields::picture(),
                    Grid::make(2)->schema([
                        TextInput::make('tag')->label('Label on picture')->placeholder('Executive MPV')->maxLength(30),
                        TextInput::make('rate')->label('Price')->placeholder('from £95/hr')->maxLength(30),
                    ]),
                    Textarea::make('text')->rows(2)->maxLength(300),
                    TagsInput::make('specs')->placeholder('7 passengers'),
                ])->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
    }
}
