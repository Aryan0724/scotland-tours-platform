<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Fabricator\BlockFields;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Hero: Big picture with the main heading. Turn on the booking form to show it underneath. */
final class HeroBlock extends PageBlock
{
    public const MODES = ['transfer' => 'Airport transfer', 'p2p' => 'Point to point', 'hourly' => 'By the hour', 'tour' => 'Day tour'];

    protected static string $name = 'hero';

    protected static ?string $component = 'site.blocks.hero';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Hero')
            ->schema([
                TextInput::make('heading')->required()->maxLength(120),
                Textarea::make('text')->rows(3)->maxLength(320),
                ...BlockFields::picture(),
                Toggle::make('show_booking')->label('Show the booking form under the picture')->default(true),
                Select::make('booking_mode')->label('Booking form opens on')->options(self::MODES)->default('transfer'),
            ]);
    }
}
