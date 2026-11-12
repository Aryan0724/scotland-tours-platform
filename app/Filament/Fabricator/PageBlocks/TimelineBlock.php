<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class TimelineBlock extends PageBlock
{
    protected static string $name = 'timeline';

    protected static ?string $component = 'site.blocks.timeline';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Dispatch & Chauffeur Timeline')
            ->schema([
                TextInput::make('heading')->default('Pre-Journey Dispatch Protocol')->maxLength(120),
                TextInput::make('eyebrow')->default('Operational Telemetry')->maxLength(60),
                TextInput::make('subtitle')->default('Every transfer begins three hours before engine ignition with forensic dispatch preparation.')->maxLength(255),
                Repeater::make('steps')->schema([
                    TextInput::make('time')->required()->maxLength(30),
                    TextInput::make('title')->required()->maxLength(80),
                    Textarea::make('desc')->required()->rows(2)->maxLength(250),
                ])->columns(1)->minItems(2)->maxItems(8)->collapsible()->itemLabel(fn(array $state): ?string => $state['title'] ?? null),
            ]);
    }
}

