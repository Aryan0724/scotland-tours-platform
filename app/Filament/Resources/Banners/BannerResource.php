<?php

declare(strict_types=1);

namespace App\Filament\Resources\Banners;

use App\Domain\Content\Models\Banner;
use App\Filament\Resources\Banners\Pages\ManageBanners;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** The thin announcement bar at the top of the website: offers, weather warnings, holiday hours. */
class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Announcement bar';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('message')->required()->maxLength(140)->columnSpanFull()
                ->placeholder('10% off Highlands tours booked in January with code WINTER10'),
            TextInput::make('link_url')->label('Link')->url()->maxLength(255)->columnSpanFull(),
            DateTimePicker::make('starts_at')->label('Show from')->seconds(false),
            DateTimePicker::make('ends_at')->label('Hide after')->seconds(false)->after('starts_at'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('message')->limit(80)->weight('semibold'),
                TextColumn::make('starts_at')->label('From')->dateTime('j M Y, H:i')->placeholder('Now'),
                TextColumn::make('ends_at')->label('Until')->dateTime('j M Y, H:i')->placeholder('No end'),
                TextColumn::make('showing')->label('Showing now')->badge()
                    ->state(fn (Banner $r): string => $r->is_active && ($r->starts_at === null || $r->starts_at->isPast()) && ($r->ends_at === null || $r->ends_at->isFuture()) ? 'Yes' : 'No')
                    ->color(fn (string $state): string => $state === 'Yes' ? 'success' : 'gray'),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBanners::route('/')];
    }
}
