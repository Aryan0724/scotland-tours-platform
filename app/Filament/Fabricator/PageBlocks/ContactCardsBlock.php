<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class ContactCardsBlock extends PageBlock
{
    protected static string $name = 'contact_cards';

    protected static ?string $component = 'site.blocks.contact-cards';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Concierge Contact Cards')
            ->schema([
                TextInput::make('heading')->default('24/7 Edinburgh Concierge & Dispatch')->maxLength(120),
                TextInput::make('eyebrow')->default('Always On Duty')->maxLength(60),
                TextInput::make('subtitle')->default('Speak directly with our Edinburgh route controllers stationed at Charlotte Square.')->maxLength(255),
                Repeater::make('cards')->schema([
                    TextInput::make('title')->required()->maxLength(60),
                    TextInput::make('subtitle')->maxLength(80),
                    TextInput::make('detail')->required()->maxLength(100),
                    TextInput::make('icon')->default('phone')->maxLength(30),
                    TextInput::make('url')->maxLength(255),
                ])->columns(2)->minItems(2)->maxItems(6)->collapsible()->itemLabel(fn(array $state): ?string => $state['title'] ?? null),
            ]);
    }
}

