<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class TestimonialsBlock extends PageBlock
{
    protected static string $name = 'testimonials';

    protected static ?string $component = 'site.blocks.testimonials';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Client Testimonials & Endorsements')
            ->schema([
                TextInput::make('heading')->default('Trusted Across Five Continents')->maxLength(120),
                TextInput::make('eyebrow')->default('Verified Client Praise')->maxLength(60),
                TextInput::make('subtitle')->default('Executive airport transfers and private Highland tours delivered with transparent fixed pricing and licensed chauffeurs.')->maxLength(255),
                Repeater::make('items')->schema([
                    TextInput::make('name')->required()->maxLength(60),
                    TextInput::make('location')->maxLength(60),
                    TextInput::make('service')->maxLength(60),
                    TextInput::make('rating')->default('5')->maxLength(5),
                    Textarea::make('text')->required()->rows(3)->maxLength(400),
                ])->columns(2)->minItems(1)->maxItems(12)->collapsible()->itemLabel(fn (array $state): ?string => $state['name'] ?? null),
            ]);
    }
}
