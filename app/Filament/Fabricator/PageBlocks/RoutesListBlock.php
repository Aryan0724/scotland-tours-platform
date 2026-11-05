<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Support\RouteOptions;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Popular routes: A ruled list of routes with live 'from' prices. */
final class RoutesListBlock extends PageBlock
{
    protected static string $name = 'routes_list';

    protected static ?string $component = 'site.blocks.routes-list';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Popular routes')
            ->schema([
                TextInput::make('heading')->default('Popular routes and transfers')->maxLength(120),
                Textarea::make('intro')->rows(2)->maxLength(300),
                Repeater::make('items')->label('Routes')->schema([
                    Select::make('route_id')->label('Route')->options(fn (): array => RouteOptions::all())->searchable()->required(),
                    TextInput::make('text')->label('Short description')->maxLength(200),
                ])->minItems(1)->collapsible()->reorderable(),
                TextInput::make('note')->label('Small print under the list')->maxLength(240)
                    ->default('Times are typical and depend on traffic. Prices are for a standard saloon; other cars are priced when you book.'),
            ]);
    }
}
