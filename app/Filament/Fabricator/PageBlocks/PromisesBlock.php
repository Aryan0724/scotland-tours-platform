<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Fabricator\BlockFields;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Promises: Short reasons to book, each with an icon. */
final class PromisesBlock extends PageBlock
{
    protected static string $name = 'promises';

    protected static ?string $component = 'site.blocks.promises';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Promises')
            ->schema([
                Repeater::make('items')->schema([
                    Select::make('icon')->options(BlockFields::ICONS)->default('fare')->required(),
                    TextInput::make('title')->required()->maxLength(60),
                    Textarea::make('text')->rows(2)->maxLength(200),
                ])->columns(1)->minItems(1)->maxItems(6)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
    }
}
