<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Catalog\Models\Location;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\Models\Banner;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Review;
use App\Domain\Partner\Models\Partner;
use App\Filament\Support\RouteOptions;
use App\View\Composers\SiteComposer;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use RalphJSmit\Filament\SEO\SEO;
use Z3d0X\FilamentFabricator\Facades\FilamentFabricator;
use Z3d0X\FilamentFabricator\View\ResourceSchemaSlot;

/**
 * Website content: extra page fields in the page builder sidebar, and the data every
 * public page needs (menus, banner, business details).
 */
final class CmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SiteComposer::class);
    }

    public function boot(): void
    {
        // Fabricator builds page URLs by walking up parent pages (cached forever) and laravel-seo
        // reads each page's seo record; layouts/blocks may also access linked records.
        // Preserve AppServiceProvider's App\* scope so vendor packages don't trigger strict errors.
        Model::handleLazyLoadingViolationUsing(static function (Model $model, string $relation): void {
            if (! str_starts_with($model::class, 'App\\')) {
                return;
            }

            if ($model instanceof Page && in_array($relation, ['parent', 'seo', 'location', 'partner', 'route'], true)) {
                return;
            }

            throw new LazyLoadingViolationException($model, $relation);
        });

        View::composer(['site.*', 'components.site.*'], SiteComposer::class);

        // Any content change refreshes cached listings, fares on pages and the sitemap.
        $bump = static function (): void {
            Cache::add('site:content-version', 1);
            Cache::increment('site:content-version');
            Cache::forget('site:banner');
        };
        foreach ([Page::class, Review::class, Banner::class] as $model) {
            $model::saved($bump);
            $model::deleted($bump);
        }

        FilamentFabricator::registerSchemaSlot(ResourceSchemaSlot::SIDEBAR_AFTER, [
            Section::make('Publishing')->schema([
                Toggle::make('is_published')->label('Published')
                    ->helperText('Drafts are only visible to staff. The sitemap updates when a page is published.'),
                Textarea::make('excerpt')->label('Summary')->rows(3)->maxLength(300)
                    ->helperText('Shown on section listings and as the search description if you leave that empty.'),
                FileUpload::make('hero_image')->label('Main image')->image()->disk('public')->directory('pages')
                    ->imageEditor()->maxSize(4096)->helperText('Landscape, at least 1600 pixels wide.'),
                Toggle::make('show_in_listings')->label('List on its section page')->default(true),
                TextInput::make('sort_order')->label('Order in listings')->numeric()->default(0),
            ]),
            Section::make('Linked to')
                ->description('Prices, meeting points and partner details fill in from here.')
                ->visible(fn (Get $get): bool => PageType::tryFrom((string) $get('layout'))?->linksTo() !== null)
                ->schema([
                    Select::make('route_id')->label('Route')->options(fn (): array => RouteOptions::all())->searchable()
                        ->visible(fn (Get $get): bool => PageType::tryFrom((string) $get('layout'))?->linksTo() === 'route')
                        ->required(fn (Get $get): bool => $get('layout') === PageType::Route->value),
                    Select::make('location_id')->label('Place')->searchable()
                        ->options(fn (): array => Location::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->visible(fn (Get $get): bool => PageType::tryFrom((string) $get('layout'))?->linksTo() === 'location'),
                    Select::make('partner_id')->label('Hotel partner')->searchable()
                        ->options(fn (): array => Partner::query()->orderBy('company_name')->pluck('company_name', 'id')->all())
                        ->visible(fn (Get $get): bool => PageType::tryFrom((string) $get('layout'))?->linksTo() === 'partner'),
                ]),
            Section::make('Search engines')
                ->description('Leave empty to use the page title and summary.')
                ->collapsible()
                ->schema([SEO::make(['title', 'description', 'robots'])]),
        ]);
    }
}
