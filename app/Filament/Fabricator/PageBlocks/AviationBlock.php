<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class AviationBlock extends PageBlock
{
    protected static string $name = 'aviation';

    protected static ?string $component = 'site.blocks.aviation';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Private Aviation & FBO Dossier')
            ->schema([
                TextInput::make('heading')->default('Tail-Number Telemetry & FBO Apron Transfers')->maxLength(120),
                TextInput::make('eyebrow')->default('Private Aviation Protocol')->maxLength(60),
                TextInput::make('subtitle')->default('Seamlessly connecting private jet charters at Edinburgh, Glasgow, and Aberdeen directly to castle estates and boardrooms.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('code')->required()->maxLength(20),
                    TextInput::make('title')->required()->maxLength(80),
                    Textarea::make('desc')->required()->rows(2)->maxLength(250),
                    TextInput::make('url')->maxLength(255),
                ])->columns(1)->minItems(2)->maxItems(6)->collapsible()->itemLabel(fn (array $state): ?string => $state['code'] ?? null),
            ]);
    }
}

