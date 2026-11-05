<?php

declare(strict_types=1);

namespace App\Filament\Resources\Drivers\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Holidays and time off. */
class UnavailabilitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'unavailabilities';

    protected static ?string $title = 'Time off';

    /** Shown on the record's view page, where Filament makes relation tabs read-only by default. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            DateTimePicker::make('starts_at')->label('From')->seconds(false)->required(),
            DateTimePicker::make('ends_at')->label('Until')->seconds(false)->after('starts_at')->required(),
            TextInput::make('reason')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('starts_at')->label('From')->dateTime('D j M Y, H:i'),
                TextColumn::make('ends_at')->label('Until')->dateTime('D j M Y, H:i'),
                TextColumn::make('reason')->placeholder('-'),
            ])
            ->headerActions([CreateAction::make()->label('Add time off')])
            ->recordActions([DeleteAction::make()]);
    }
}
