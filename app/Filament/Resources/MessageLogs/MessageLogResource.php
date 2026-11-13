<?php

declare(strict_types=1);

namespace App\Filament\Resources\MessageLogs;

use App\Domain\Messaging\Enums\MessageChannel;
use App\Domain\Messaging\Models\MessageLog;
use App\Filament\Resources\MessageLogs\Pages\ListMessageLogs;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Read-only outbox: every email and SMS the platform sent, with its delivery status so staff
 * can spot a confirmation that failed to reach a customer or driver. The per-booking view shows
 * only that booking's messages; this is the business-wide log. Nothing here is editable.
 */
class MessageLogResource extends Resource
{
    protected static ?string $model = MessageLog::class;

    protected static ?string $slug = 'messages-log';

    protected static ?string $modelLabel = 'message';

    protected static ?string $pluralModelLabel = 'messages log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 8;

    public static function canViewAny(): bool
    {
        return Auth::user()?->can(Permission::MessagingManage) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** @return array<string, string> the two statuses a logged message can have */
    private static function statuses(): array
    {
        return ['sent' => 'Sent', 'failed' => 'Failed'];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('created_at')->label('When')->dateTime('D j M Y, H:i'),
            TextEntry::make('channel')->label('Channel')->badge(),
            TextEntry::make('recipient')->label('To')->copyable(),
            TextEntry::make('status')->label('Status')->badge()
                ->color(fn (string $state): string => $state === 'failed' ? 'danger' : 'success')
                ->formatStateUsing(fn (string $state): string => self::statuses()[$state] ?? ucfirst($state)),
            TextEntry::make('template_key')->label('Template')->placeholder('-'),
            TextEntry::make('title')->label('Subject')->placeholder('-'),
            TextEntry::make('subject')->label('About')->state(fn (MessageLog $r): string => self::subjectLabel($r)),
            TextEntry::make('provider_reference')->label('Provider reference')->placeholder('-')->copyable(),
            TextEntry::make('error')->label('Error')->placeholder('-')->columnSpanFull()->visible(fn (MessageLog $r): bool => filled($r->error)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('channel')->label('Channel')->badge(),
                TextColumn::make('recipient')->label('To')->searchable(),
                TextColumn::make('title')->label('Subject')->placeholder('-')->searchable()->limit(40),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state): string => $state === 'failed' ? 'danger' : 'success')
                    ->formatStateUsing(fn (string $state): string => self::statuses()[$state] ?? ucfirst($state)),
                TextColumn::make('template_key')->label('Template')->placeholder('-')->toggleable(),
                TextColumn::make('error')->label('Error')->placeholder('-')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('channel')->label('Channel')->options(MessageChannel::options()),
                SelectFilter::make('status')->label('Status')->options(self::statuses()),
                SelectFilter::make('template_key')->label('Template')
                    ->options(fn (): array => MessageLog::query()->whereNotNull('template_key')->distinct()->orderBy('template_key')->pluck('template_key', 'template_key')->all()),
                Filter::make('date')->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $d) => $query->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $query, $d) => $query->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMessageLogs::route('/')];
    }

    private static function subjectLabel(MessageLog $r): string
    {
        if ($r->subject_type === null) {
            return '-';
        }

        return Str::headline(class_basename($r->subject_type)).' #'.$r->subject_id;
    }
}
