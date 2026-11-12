<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class ServiceDisciplinesBlock extends PageBlock
{
    protected static string $name = 'service_disciplines';

    protected static ?string $component = 'site.blocks.service-disciplines';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Complete Services Portfolio')
            ->schema([
                TextInput::make('heading')->default('Every Scottish Journey Arranged')->maxLength(120),
                TextInput::make('eyebrow')->default('Service Disciplines')->maxLength(60),
                TextInput::make('subtitle')->default('Book instant airport and city transfers online, or request bespoke concierge orchestration for weddings, tours, and roadshows.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('icon')->default('car')->maxLength(30),
                    TextInput::make('title')->required()->maxLength(60),
                    TextInput::make('badge')->maxLength(30),
                    Textarea::make('description')->required()->rows(2)->maxLength(200),
                    TextInput::make('url')->required()->maxLength(255),
                ])->columns(2)->minItems(2)->maxItems(8)->collapsible()->itemLabel(fn(array $state): ?string => $state['title'] ?? null),
            ]);
    }
}

