<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads;

use App\Domain\Crm\Actions\MoveLead;
use App\Domain\Crm\Enums\LeadActivityType;
use App\Domain\Crm\Enums\LeadLostReason;
use App\Domain\Crm\Enums\LeadService;
use App\Domain\Crm\Enums\LeadSource;
use App\Domain\Crm\Enums\LeadStage;
use App\Domain\Crm\Enums\LeadType;
use App\Domain\Crm\Models\Lead;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Leads\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Leads\RelationManagers\QuotationsRelationManager;
use App\Filament\Support\Fields;
use App\Filament\Support\NavigationGroup;
use App\Models\User;
use App\Support\Auth\Role;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Sales pipeline (admin guide section 10). Sales executives see only their own leads
 * unless they have "view all leads"; every move is written to the lead's activity.
 */
class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Sales;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        if ($user = auth()->user()) {
            $query->visibleTo($user);
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        $overdue = static::getEloquentQuery()->overdueFollowUp()->count();

        return $overdue > 0 ? (string) $overdue : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Follow-ups overdue';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Contact')->columnSpan(2)->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('company')->maxLength(120),
                TextInput::make('email')->email()->requiredWithout('phone'),
                TextInput::make('phone')->tel()->requiredWithout('email'),
            ]),
            Section::make('Owner')->columnSpan(1)->schema([
                Select::make('assigned_to')
                    ->label('Assigned to')
                    ->options(fn (): array => self::salesTeam())
                    ->default(fn (): ?int => auth()->id())
                    ->disabled(fn (?Lead $record): bool => $record !== null && ! auth()->user()->can('reassign', $record))
                    ->dehydrated(fn (?Lead $record): bool => $record === null || auth()->user()->can('reassign', $record)),
                DateTimePicker::make('next_follow_up_at')->label('Next follow-up')->seconds(false),
            ]),
            Section::make('Enquiry')->columnSpan(2)->columns(2)->schema([
                Select::make('type')->options(LeadType::class)->default(LeadType::Customer)->required(),
                Select::make('service')->options(LeadService::class),
                Select::make('source')->options(LeadSource::class)->default(LeadSource::Phone)->required(),
                TextInput::make('campaign')->maxLength(120),
                DatePicker::make('travel_date'),
                TextInput::make('passengers')->numeric()->minValue(1)->maxValue(500),
                Fields::money('estimated_value_pence', 'Estimated value'),
                Textarea::make('message')->label('What they asked for')->rows(4)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Enquiry')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('company')->placeholder('-'),
                TextEntry::make('email')->copyable()->placeholder('-'),
                TextEntry::make('phone')->copyable()->placeholder('-'),
                TextEntry::make('service')->badge()->placeholder('-'),
                TextEntry::make('travel_date')->date('j M Y')->placeholder('-'),
                TextEntry::make('passengers')->placeholder('-'),
                TextEntry::make('estimated_value_pence')->label('Estimated value')->money('GBP', divideBy: 100)->placeholder('-'),
                TextEntry::make('message')->columnSpanFull()->placeholder('-'),
            ]),
            Section::make('Pipeline')->columnSpan(1)->schema([
                TextEntry::make('stage')->badge(),
                TextEntry::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                TextEntry::make('next_follow_up_at')->label('Next follow-up')->dateTime('D j M, H:i')->placeholder('-')
                    ->color(fn (Lead $r): ?string => $r->next_follow_up_at?->isPast() && ! $r->stage->isClosed() ? 'danger' : null),
                TextEntry::make('source')->badge()->helperText(fn (Lead $r): ?string => $r->campaign),
                TextEntry::make('customer.name')->label('Customer record')->placeholder('None yet')
                    ->url(fn (Lead $r): ?string => $r->customer_id ? CustomerResource::getUrl('view', ['record' => $r->customer_id]) : null),
                TextEntry::make('convertedBooking.reference')->label('Booking')->placeholder('-')
                    ->url(fn (Lead $r): ?string => $r->converted_booking_id ? BookingResource::getUrl('view', ['record' => $r->converted_booking_id]) : null),
                TextEntry::make('lost_reason')->label('Lost because')->badge()->color('gray')->visible(fn (Lead $r): bool => $r->stage === LeadStage::Lost)
                    ->helperText(fn (Lead $r): ?string => $r->lost_note),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('assignee'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(['name', 'email', 'phone', 'company'])->weight('semibold')
                    ->description(fn (Lead $r): ?string => $r->company ?: $r->email),
                TextColumn::make('service')->badge()->placeholder('-'),
                TextColumn::make('stage')->badge()->sortable(),
                TextColumn::make('source')->badge()->color('gray')->toggleable(),
                TextColumn::make('travel_date')->date('j M Y')->sortable()->placeholder('-'),
                TextColumn::make('estimated_value_pence')->label('Value')->money('GBP', divideBy: 100)->sortable()->placeholder('-'),
                TextColumn::make('assignee.name')->label('Owner')->placeholder('Unassigned')->toggleable(),
                TextColumn::make('next_follow_up_at')->label('Follow up')->since()->sortable()->placeholder('-')
                    ->color(fn (Lead $r): ?string => $r->next_follow_up_at?->isPast() && ! $r->stage->isClosed() ? 'danger' : null),
            ])
            ->filters([
                SelectFilter::make('stage')->options(LeadStage::options())->multiple()
                    ->default([LeadStage::New->value, LeadStage::Contacted->value, LeadStage::FollowUp->value, LeadStage::QuotationSent->value]),
                SelectFilter::make('service')->options(LeadService::options()),
                SelectFilter::make('source')->options(LeadSource::options()),
                SelectFilter::make('assigned_to')->label('Owner')->options(fn (): array => self::salesTeam())
                    ->visible(fn (): bool => auth()->user()->can('crm.view_all')),
                Filter::make('overdue')->label('Follow-up overdue')->query(fn (Builder $query) => $query->overdueFollowUp()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function moveAction(): Action
    {
        return Action::make('move')
            ->label('Move stage')
            ->icon(Heroicon::OutlinedArrowRightCircle)
            ->visible(fn (Lead $record): bool => ! $record->stage->isClosed())
            ->authorize(fn (Lead $record): bool => auth()->user()->can('update', $record))
            ->fillForm(fn (Lead $record): array => ['stage' => $record->stage->value])
            ->schema([
                Select::make('stage')->options(collect(LeadStage::cases())->reject(fn (LeadStage $s): bool => $s->isClosed())->mapWithKeys(fn (LeadStage $s): array => [$s->value => $s->getLabel()])->all())->required(),
                DateTimePicker::make('next_follow_up_at')->label('Next follow-up')->seconds(false)->default(now()->addDay()->setTime(10, 0)),
                TextInput::make('note')->maxLength(250),
            ])
            ->action(function (array $data, Lead $record, Action $action): void {
                try {
                    app(MoveLead::class)->toStage($record, LeadStage::from($data['stage']), auth()->user(),
                        filled($data['next_follow_up_at']) ? now()->parse($data['next_follow_up_at']) : null, $data['note'] ?? null);
                } catch (DomainException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Lead updated')->send();
            });
    }

    public static function logAction(): Action
    {
        return Action::make('log')
            ->label('Log activity')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('gray')
            ->authorize(fn (Lead $record): bool => auth()->user()->can('update', $record))
            ->schema([
                Select::make('type')->options(collect(LeadActivityType::cases())->reject(fn ($t): bool => $t === LeadActivityType::StageChange)->mapWithKeys(fn ($t): array => [$t->value => $t->getLabel()])->all())
                    ->default(LeadActivityType::Call->value)->required(),
                Textarea::make('body')->label('What happened')->rows(3)->required(),
                DateTimePicker::make('next_follow_up_at')->label('Next follow-up')->seconds(false),
            ])
            ->action(function (array $data, Lead $record): void {
                app(MoveLead::class)->log($record, auth()->user(), LeadActivityType::from($data['type']), $data['body']);
                if (filled($data['next_follow_up_at'])) {
                    $record->update(['next_follow_up_at' => $data['next_follow_up_at']]);
                }
                Notification::make()->success()->title('Activity logged')->send();
            });
    }

    public static function lostAction(): Action
    {
        return Action::make('lost')
            ->label('Mark as lost')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Lead $record): bool => ! $record->stage->isClosed())
            ->authorize(fn (Lead $record): bool => auth()->user()->can('update', $record))
            ->schema([
                Select::make('reason')->options(LeadLostReason::class)->required(),
                TextInput::make('note')->maxLength(250),
            ])
            ->action(function (array $data, Lead $record): void {
                $reason = $data['reason'] instanceof LeadLostReason ? $data['reason'] : LeadLostReason::from($data['reason']);
                app(MoveLead::class)->markLost($record, $reason, auth()->user(), $data['note'] ?? null);
                Notification::make()->success()->title('Lead marked as lost')->send();
            });
    }

    public static function convertAction(): Action
    {
        return Action::make('convert')
            ->label('Convert to booking')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Lead $record): bool => ! $record->stage->isClosed() && BookingResource::canCreate())
            ->url(fn (Lead $record): string => BookingResource::getUrl('create', ['lead' => $record->getKey()]));
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class, QuotationsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'create' => CreateLead::route('/create'),
            'view' => ViewLead::route('/{record}'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }

    /** @return array<int, string> */
    public static function salesTeam(): array
    {
        return User::query()
            ->role([Role::SalesExecutive->value, Role::OperationsManager->value, Role::SuperAdmin->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
