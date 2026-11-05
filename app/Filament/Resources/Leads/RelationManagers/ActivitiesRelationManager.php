<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Domain\Crm\Enums\LeadActivityType;
use App\Domain\Crm\Models\LeadActivity;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Timeline of calls, emails, notes and stage changes. Entries are never edited. */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Activity';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                TextColumn::make('occurred_at')->label('When')->dateTime('D j M, H:i')->description(fn (LeadActivity $r): string => $r->occurred_at->diffForHumans()),
                TextColumn::make('type')->badge(),
                TextColumn::make('body')->label('')->wrap(),
                TextColumn::make('user.name')->label('By')->placeholder('System'),
            ])
            ->filters([SelectFilter::make('type')->options(LeadActivityType::options())])
            ->paginated([25, 50]);
    }
}
