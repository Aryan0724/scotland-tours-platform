<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Support\RouteOptions;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Fixed fares table: Live fares from the pricing section for the page's route, or every route from the page's place. */
final class FaresTableBlock extends PageBlock
{
    protected static string $name = 'fares_table';

    protected static ?string $component = 'site.blocks.fares-table';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Fixed fares table')
            ->schema([
                TextInput::make('heading')->default('Fixed fares')->maxLength(120),
                Textarea::make('intro')->rows(2)->maxLength(300)
                    ->default('One price per car, including VAT, tolls and airport charges. Night fares (11pm to 6am) add 20%.'),
                Select::make('route_ids')->label('Routes (optional)')->multiple()->searchable()->options(fn (): array => RouteOptions::all())
                    ->helperText("Leave empty to use the page's own route or place."),
            ]);
    }
}
