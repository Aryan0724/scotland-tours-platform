<?php

declare(strict_types=1);

namespace App\Filament\Resources\Drivers\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The driver's usual weekly shifts. Jobs outside them show a warning on the dispatch screen. */
class ShiftsRelationManager extends RelationManager
{
    protected static string $relationship = 'shifts';

    private const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** Shown on the record's view page, where Filament makes relation tabs read-only by default. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Select::make('day_of_week')->label('Day')->options(self::DAYS)->required(),
            TimePicker::make('starts_at')->label('From')->seconds(false)->required(),
            TimePicker::make('ends_at')->label('Until')->seconds(false)->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('day_of_week')
            ->columns([
                TextColumn::make('day_of_week')->label('Day')->formatStateUsing(fn (int $state): string => self::DAYS[$state]),
                TextColumn::make('starts_at')->label('From')->time('H:i'),
                TextColumn::make('ends_at')->label('Until')->time('H:i'),
            ])
            ->headerActions([CreateAction::make()->label('Add shift')])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('No shift pattern')
            ->emptyStateDescription('Without shifts the driver is treated as flexible.');
    }
}
