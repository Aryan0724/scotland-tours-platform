<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Fabricator\BlockFields;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Occasions: Two or three side-by-side pictures with text, such as weddings and corporate travel. */
final class OccasionsBlock extends PageBlock
{
    protected static string $name = 'occasions';

    protected static ?string $component = 'site.blocks.occasions';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Occasions')
            ->schema([
                Repeater::make('items')->schema([
                    TextInput::make('title')->required()->maxLength(80),
                    ...BlockFields::picture(),
                    Textarea::make('text')->rows(3)->maxLength(300),
                    TagsInput::make('points')->label('Bullet points')->placeholder('Add a point'),
                    ...BlockFields::button('button', 'Ask about your date'),
                ])->minItems(1)->maxItems(3)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
    }
}
