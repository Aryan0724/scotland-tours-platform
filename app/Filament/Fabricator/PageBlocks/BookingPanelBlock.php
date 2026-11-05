<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Booking form: The quick booking form with live prices. */
final class BookingPanelBlock extends PageBlock
{
    protected static string $name = 'booking_panel';

    protected static ?string $component = 'site.blocks.booking-panel';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Booking form')
            ->schema([
                Select::make('booking_mode')->label('Opens on')->options(HeroBlock::MODES)->default('transfer'),
                TextInput::make('heading')->maxLength(120)->placeholder('Optional heading above the form'),
            ]);
    }
}
