<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

final class CredentialsBlock extends PageBlock
{
    protected static string $name = 'credentials';

    protected static ?string $component = 'site.blocks.credentials';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Credentials & Compliance')
            ->schema([
                TextInput::make('heading')->default('Credentials, Licences & Passenger Safety')->maxLength(120),
                TextInput::make('eyebrow')->default('Vetted Governance')->maxLength(60),
                Repeater::make('items')->schema([
                    TextInput::make('icon')->default('shield')->maxLength(30),
                    TextInput::make('label')->required()->maxLength(60),
                    TextInput::make('desc')->required()->maxLength(160),
                ])->columns(1)->minItems(2)->maxItems(6)->collapsible()->itemLabel(fn (array $state): ?string => $state['label'] ?? null),
            ]);
    }
}
