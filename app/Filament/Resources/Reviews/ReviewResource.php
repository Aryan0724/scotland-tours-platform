<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews;

use App\Domain\Content\Models\Review;
use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Filament\Support\NavigationGroup;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Customer reviews shown on the website. Only real reviews: each one records its source,
 * and website reviews link back to the completed booking they came from.
 */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 2;

    private const SOURCES = ['website' => 'Website', 'google' => 'Google', 'tripadvisor' => 'Tripadvisor', 'trustpilot' => 'Trustpilot'];

    public static function getNavigationBadge(): ?string
    {
        $pending = Review::query()->where('is_published', false)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('author_name')->label('Name as shown')->required()->maxLength(80),
            TextInput::make('author_location')->label('From')->maxLength(80),
            Select::make('rating')->options([5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'])->required(),
            Select::make('source')->options(self::SOURCES)->default('website')->required(),
            DatePicker::make('reviewed_on')->label('Review date'),
            TextEntry::make('booking_ref')->label('Booking')->state(fn (?Review $record): ?string => $record?->booking?->reference)->placeholder('Not linked'),
            Textarea::make('body')->label('Review')->rows(5)->required()->columnSpanFull()
                ->helperText('Correct obvious typos only. Do not change what the customer said.'),
            Toggle::make('is_published')->label('Show on website'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('author_name')->label('Name')->searchable()->weight('semibold')->description(fn (Review $r): ?string => $r->author_location),
                TextColumn::make('rating')->formatStateUsing(fn (int $state): string => str_repeat('★', $state))->color('warning'),
                TextColumn::make('body')->label('Review')->limit(90)->wrap(),
                TextColumn::make('source')->badge()->color('gray')->formatStateUsing(fn (string $state): string => self::SOURCES[$state] ?? $state),
                ToggleColumn::make('is_published')->label('Live'),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Published'),
                SelectFilter::make('rating')->options([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star']),
                SelectFilter::make('source')->options(self::SOURCES),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')->label('Publish')->icon(Heroicon::OutlinedEye)
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => true]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unpublish')->label('Hide')->icon(Heroicon::OutlinedEyeSlash)
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => false]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
