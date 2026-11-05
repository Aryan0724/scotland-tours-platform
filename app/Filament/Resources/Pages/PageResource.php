<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages;

use App\Domain\Catalog\Models\Location;
use App\Domain\Content\Enums\PageTemplate;
use App\Domain\Content\Models\Page;
use App\Domain\Partner\Models\Partner;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Support\NavigationGroup;
use App\Filament\Support\RouteOptions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Landing pages for airports, cities, routes and services (admin guide section 13).
 * The website renders them from these fields and shows live prices for the linked route.
 */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Landing pages';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Page')->columnSpan(2)->columns(2)->schema([
                Select::make('template')->options(PageTemplate::class)->required()->live(),
                TextInput::make('title')->required()->maxLength(160)->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set, string $operation): void {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->required()->maxLength(160)->alphaDash()->unique(ignoreRecord: true)
                    ->prefix(fn (): string => rtrim((string) config('scotland.website_url'), '/').'/'),
                TextInput::make('heading')->label('Main heading (H1)')->required()->maxLength(160),
                Select::make('route_id')->label('Route for live prices')->options(fn (): array => RouteOptions::all())->searchable()
                    ->visible(fn (Get $get): bool => in_array($get('template'), [PageTemplate::Route, PageTemplate::Route->value, PageTemplate::Airport, PageTemplate::Airport->value], true)),
                Select::make('location_id')->label('Place')->options(fn (): array => Location::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()
                    ->visible(fn (Get $get): bool => in_array($get('template'), [PageTemplate::Airport, PageTemplate::Airport->value, PageTemplate::City, PageTemplate::City->value], true)),
                Select::make('partner_id')->label('Partner')->options(fn (): array => Partner::query()->orderBy('company_name')->pluck('company_name', 'id')->all())->searchable()
                    ->visible(fn (Get $get): bool => in_array($get('template'), [PageTemplate::Partner, PageTemplate::Partner->value], true)),
                RichEditor::make('body')->columnSpanFull()
                    ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                Repeater::make('faqs')->label('Questions and answers')->schema([
                    TextInput::make('question')->required(),
                    Textarea::make('answer')->rows(2)->required(),
                ])->collapsible()->itemLabel(fn (array $state): ?string => $state['question'] ?? null)->columnSpanFull(),
            ]),
            Section::make('Search engines')->columnSpan(1)->schema([
                Toggle::make('is_published')->label('Published'),
                TextInput::make('meta_title')->maxLength(70)->helperText('Up to 60 characters shows in full on Google.'),
                Textarea::make('meta_description')->rows(4)->maxLength(320)->helperText('Aim for 140 to 160 characters.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->searchable()->weight('semibold')->description(fn (Page $r): string => '/'.$r->slug),
                TextColumn::make('template')->badge(),
                ToggleColumn::make('is_published')->label('Live'),
                TextColumn::make('updated_at')->label('Edited')->since(),
            ])
            ->filters([SelectFilter::make('template')->options(PageTemplate::options())])
            ->recordActions([
                Action::make('open')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Page $r): string => rtrim((string) config('scotland.website_url'), '/').'/'.$r->slug, true)
                    ->visible(fn (Page $r): bool => $r->is_published),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
