<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLog;

use App\Filament\Resources\ActivityLog\Pages\ListActivities;
use App\Filament\Support\NavigationGroup;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Read-only audit trail (admin guide section 2): who changed what and when, plus sign-ins,
 * failed sign-ins, exports and permission changes. Nothing here can be edited or deleted.
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'activity-log';

    protected static ?string $modelLabel = 'activity';

    protected static ?string $pluralModelLabel = 'activity log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?int $navigationSort = 9;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('created_at')->label('When')->dateTime('D j M Y, H:i:s'),
            TextEntry::make('causer.name')->label('By')->placeholder('System'),
            TextEntry::make('description')->label('What'),
            TextEntry::make('subject')->label('Record')->state(fn (Activity $r): string => self::subjectLabel($r)),
            KeyValueEntry::make('old')->label('Before')->state(fn (Activity $r): array => self::flatten($r->attribute_changes?->get('old') ?? []))
                ->visible(fn (Activity $r): bool => filled($r->attribute_changes?->get('old'))),
            KeyValueEntry::make('new')->label('After')->state(fn (Activity $r): array => self::flatten($r->attribute_changes?->get('attributes') ?? []))
                ->visible(fn (Activity $r): bool => filled($r->attribute_changes?->get('attributes'))),
            KeyValueEntry::make('properties')->label('Details')->state(fn (Activity $r): array => self::flatten($r->properties?->all() ?? []))
                ->visible(fn (Activity $r): bool => $r->properties?->isNotEmpty() ?? false)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('causer'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('causer.name')->label('By')->placeholder('System')->searchable(),
                TextColumn::make('description')->label('What')->searchable()->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('subject_type')->label('Record')->state(fn (Activity $r): string => self::subjectLabel($r)),
                TextColumn::make('log_name')->label('Log')->badge()->color(fn (string $state): string => $state === 'security' ? 'danger' : 'gray')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('log_name')->label('Log')->options(fn (): array => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name', 'log_name')->filter()->all()),
                SelectFilter::make('subject_type')->label('Record type')->options(fn (): array => Activity::query()->distinct()->whereNotNull('subject_type')->pluck('subject_type')->mapWithKeys(fn (string $t): array => [$t => Str::headline($t)])->all()),
                SelectFilter::make('causer_id')->label('Staff member')->searchable()
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value']) ? $query->where('causer_type', (new User)->getMorphClass())->where('causer_id', $data['value']) : $query),
                Filter::make('date')->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $d) => $query->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $query, $d) => $query->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListActivities::route('/')];
    }

    private static function subjectLabel(Activity $r): string
    {
        if ($r->subject_type === null) {
            return '-';
        }

        return Str::headline($r->subject_type).' #'.$r->subject_id;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<string, string>
     */
    private static function flatten(array $values): array
    {
        $out = [];
        foreach ($values as $key => $value) {
            $out[(string) $key] = is_scalar($value) || $value === null ? (string) ($value ?? '') : (string) json_encode($value);
        }

        return $out;
    }
}
