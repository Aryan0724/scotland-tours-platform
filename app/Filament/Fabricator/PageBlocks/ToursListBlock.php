<?php

declare(strict_types=1);

namespace App\Filament\Fabricator\PageBlocks;

use App\Domain\Content\Models\Page;
use App\Filament\Fabricator\BlockFields;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

/** Tours: Alternating picture and text rows. Pick tour pages, or write the tours here. */
final class ToursListBlock extends PageBlock
{
    protected static string $name = 'tours_list';

    protected static ?string $component = 'site.blocks.tours-list';

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label('Tours')
            ->schema([
                TextInput::make('heading')->default('Highland, castle and whisky tours')->maxLength(120),
                Textarea::make('intro')->rows(2)->maxLength(300),
                Select::make('source')->label('Tours to show')->options(['pages' => 'Tour pages', 'manual' => 'Write them here'])->default('pages')->live(),
                Select::make('page_ids')->label('Tour pages')->multiple()->searchable()
                    ->options(fn (): array => Page::query()->where('layout', 'tour')->orderBy('title')->pluck('title', 'id')->all())
                    ->helperText('Leave empty to show every published tour page.')
                    ->visible(fn (Get $get): bool => $get('source') !== 'manual'),
                Repeater::make('items')->schema([
                    TextInput::make('title')->required()->maxLength(80),
                    ...BlockFields::picture(),
                    Grid::make(3)->schema([
                        TextInput::make('tag')->label('Label on picture')->maxLength(24),
                        TextInput::make('duration')->maxLength(40),
                        TextInput::make('area')->label('Where')->maxLength(80),
                    ]),
                    Textarea::make('text')->rows(3)->maxLength(400),
                    TextInput::make('price_label')->label('Price')->placeholder('from £495, or Price on request')->maxLength(40),
                    ...BlockFields::button('button', 'Plan this tour'),
                ])->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->visible(fn (Get $get): bool => $get('source') === 'manual'),
            ]);
    }
}
