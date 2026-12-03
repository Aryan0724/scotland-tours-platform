<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Crm\Models\Lead;
use App\Filament\Resources\Leads\LeadResource;
use App\Support\Auth\Permission;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** A salesperson's to-do list: open leads whose follow-up is due today or overdue. */
class FollowUpsDue extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 1,
    ];

    protected static ?string $heading = 'Lead Follow-Ups Due · CRM Pipeline';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::CrmView);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Lead::query()->visibleTo(auth()->user())->open()->whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '<=', now()->endOfDay())->orderBy('next_follow_up_at')->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->description(fn (Lead $r): ?string => $r->service?->getLabel()),
                TextColumn::make('stage')->badge(),
                TextColumn::make('next_follow_up_at')->label('Due')->since()
                    ->color(fn (Lead $r): ?string => $r->next_follow_up_at->isPast() ? 'danger' : null),
            ])
            ->recordUrl(fn (Lead $r): string => LeadResource::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('All caught up');
    }
}
