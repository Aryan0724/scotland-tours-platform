<?php

declare(strict_types=1);

namespace App\Filament\Cms;

use App\Domain\Content\Models\Page;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use Z3d0X\FilamentFabricator\Resources\PageResource as FabricatorPageResource;

/**
 * Website pages (admin guide section 13), using the Filament Fabricator page builder.
 * Extra fields (publishing, linked route or place, search engine settings) are added
 * to the builder's sidebar in CmsServiceProvider. Kept outside app/Filament/Resources
 * because the Fabricator plugin registers it.
 */
class PageResource extends FabricatorPageResource
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 1;

    public static function getModel(): string
    {
        return Page::class;
    }

    public static function getModelLabel(): string
    {
        return 'page';
    }

    public static function getPluralModelLabel(): string
    {
        return 'pages';
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['parent', 'editor']))
            ->defaultSort('updated_at', 'desc')
            ->pushColumns([
                ToggleColumn::make('is_published')->label('Live'),
                TextColumn::make('updated_at')->label('Edited')->since()->sortable()
                    ->description(fn (Page $r): ?string => $r->editor?->name),
            ])
            ->pushFilters([
                TernaryFilter::make('is_published')->label('Published'),
            ]);
    }
}
