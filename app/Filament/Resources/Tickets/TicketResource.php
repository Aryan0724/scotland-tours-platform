<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tickets;

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Helpdesk\Actions\ManageTicket;
use App\Domain\Helpdesk\Actions\ReplyToTicket;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\TicketPriority;
use App\Domain\Helpdesk\Enums\TicketStatus;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\Ticket;
use App\Filament\Pages\ChatInbox;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Support\NavigationGroup;
use App\Models\User;
use App\Support\Auth\Permission;
use BackedEnum;
use Coderflex\LaravelTicket\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Support tickets (coderflex/laravel-ticket): issues raised by customers and drivers in the
 * apps, from a chat, or by staff after a call. Replies reach the customer or driver by email;
 * internal notes stay here. Every change is in the activity log.
 */
class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Bookings;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getNavigationBadge(): ?string
    {
        $waiting = Ticket::query()->needsReply()->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Tickets waiting for a reply';
    }

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['reference', 'title'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Issue')->columnSpan(2)->schema([
                Select::make('category_id')->label('Category')
                    ->options(fn (): array => Category::query()->orderBy('id')->pluck('name', 'id')->all())
                    ->required(),
                TextInput::make('title')->required()->maxLength(180),
                Textarea::make('description')->label('What happened')->rows(6)->required(),
                Select::make('priority')->options(TicketPriority::class)->default(TicketPriority::Normal->value)->required(),
            ]),
            Section::make('About')->columnSpan(1)->schema([
                Select::make('booking_id')->label('Booking')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Booking::query()
                        ->where('reference', 'like', '%'.strtoupper($search).'%')
                        ->latest('id')->limit(20)->pluck('reference', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Booking::query()->whereKey($value)->value('reference'))
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        // Pick the customer and driver from the chosen booking so staff see and can adjust them.
                        $booking = filled($state)
                            ? Booking::query()->select(['id', 'customer_id', 'driver_id'])->find($state)
                            : null;
                        if ($booking !== null) {
                            $set('customer_id', $booking->customer_id);
                            $set('driver_id', $booking->driver_id);
                        }
                    })
                    ->helperText('Picks the customer and driver from the booking; you can still change them.'),
                Select::make('customer_id')->label('Customer')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Customer::query()
                        ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->limit(20)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->whereKey($value)->value('name')),
                Select::make('driver_id')->label('Driver')
                    ->options(fn (): array => Driver::query()->orderBy('first_name')->get()->mapWithKeys(fn (Driver $d): array => [$d->id => $d->name])->all())
                    ->searchable(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make(fn (Ticket $record): string => $record->title)->columnSpan(2)->schema([
                ViewEntry::make('conversation')->hiddenLabel()->view('filament.tickets.conversation'),
            ]),
            Section::make('Ticket')->columnSpan(1)->schema([
                TextEntry::make('reference')->copyable(),
                TextEntry::make('status')->badge()
                    ->helperText(fn (Ticket $r): ?string => match (true) {
                        $r->isOpen() && $r->awaiting_reply => 'Waiting for us',
                        $r->isOpen() => 'Waiting for the customer or driver',
                        $r->is_resolved => 'Resolved',
                        default => null,
                    }),
                TextEntry::make('priority')->badge(),
                TextEntry::make('category.name')->label('Category')->placeholder('-'),
                TextEntry::make('source')->label('Raised by')->badge()
                    ->helperText(fn (Ticket $r): ?string => $r->user?->getAttribute('name')),
                TextEntry::make('assignedToUser.name')->label('Assigned to')->placeholder('Nobody'),
                TextEntry::make('booking.reference')->label('Booking')->placeholder('-')
                    ->url(fn (Ticket $r): ?string => $r->booking_id ? BookingResource::getUrl('view', ['record' => $r->booking_id]) : null),
                TextEntry::make('customer.name')->label('Customer')->placeholder('-')
                    ->helperText(fn (Ticket $r): ?string => $r->customer ? trim(($r->customer->email ?? '').' '.($r->customer->phone ?? '')) : null)
                    ->url(fn (Ticket $r): ?string => $r->customer_id ? CustomerResource::getUrl('view', ['record' => $r->customer_id]) : null),
                TextEntry::make('driver.name')->label('Driver')->placeholder('-')
                    ->url(fn (Ticket $r): ?string => $r->driver_id ? DriverResource::getUrl('view', ['record' => $r->driver_id]) : null),
                TextEntry::make('thread_id')->label('Chat')->placeholder('-')
                    ->formatStateUsing(fn (): string => 'Open the chat')
                    ->url(fn (Ticket $r): ?string => $r->thread_id ? ChatInbox::getUrl(['chat' => $r->thread_id, 'show' => 'open']) : null),
                IconEntry::make('is_locked')->label('Closed for replies')->boolean()->visible(fn (Ticket $r): bool => $r->is_locked),
                TextEntry::make('created_at')->label('Opened')->dateTime('D j M Y, H:i'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'booking', 'customer', 'driver', 'assignedToUser']))
            ->defaultSort('last_reply_at', 'desc')
            ->poll('30s')
            ->columns([
                TextColumn::make('reference')->searchable()->weight('semibold')
                    ->description(fn (Ticket $r): string => $r->title),
                TextColumn::make('category.name')->label('Category')->placeholder('-')->toggleable(),
                TextColumn::make('status')->badge()->sortable(),
                IconColumn::make('awaiting_reply')->label('Waiting for us')->boolean()
                    ->trueIcon(Heroicon::OutlinedClock)->falseIcon(Heroicon::OutlinedCheck)
                    ->trueColor('warning')->falseColor('gray'),
                TextColumn::make('priority')->badge()->sortable(),
                TextColumn::make('source')->label('From')->badge()->toggleable(),
                TextColumn::make('customer.name')->label('Customer')->placeholder('-')->searchable()->toggleable(),
                TextColumn::make('driver.first_name')->label('Driver')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('booking.reference')->label('Booking')->placeholder('-')->searchable(),
                TextColumn::make('assignedToUser.name')->label('Assigned to')->placeholder('Nobody')->toggleable(),
                TextColumn::make('last_reply_at')->label('Last reply')->since()->sortable(),
            ])
            ->filters([
                Filter::make('waiting')->label('Waiting for us')->query(fn (Builder $q) => $q->where('status', TicketStatus::Open->value)->where('awaiting_reply', true))->default(),
                Filter::make('mine')->label('Assigned to me')->query(fn (Builder $q) => $q->where('assigned_to', auth()->id())),
                SelectFilter::make('status')->options(TicketStatus::class)->default(TicketStatus::Open->value),
                SelectFilter::make('priority')->options(TicketPriority::class),
                SelectFilter::make('category_id')->label('Category')->options(fn (): array => Category::query()->orderBy('id')->pluck('name', 'id')->all()),
                SelectFilter::make('source')->label('From')->options(Party::class),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function replyAction(bool $internal = false): Action
    {
        return Action::make($internal ? 'note' : 'reply')
            ->label($internal ? 'Add a note' : 'Reply')
            ->icon($internal ? Heroicon::OutlinedPencilSquare : Heroicon::OutlinedPaperAirplane)
            ->color($internal ? 'gray' : 'primary')
            ->authorize(fn (Ticket $record): bool => auth()->user()->can('reply', $record))
            ->visible(fn (Ticket $record): bool => $record->status !== TicketStatus::Archived)
            ->modalHeading($internal ? 'Add an internal note' : 'Reply to the customer or driver')
            ->modalDescription($internal ? 'Only staff can see notes.' : 'They get your reply by email, and by text if that message is switched on.')
            ->schema([
                Textarea::make('body')->label($internal ? 'Note' : 'Reply')->rows(6)->required()->maxLength(5000),
            ])
            ->action(function (array $data, Ticket $record) use ($internal): void {
                try {
                    app(ReplyToTicket::class)->handle($record, auth()->user(), Party::Staff, (string) $data['body'], $internal);
                    Notification::make()->title($internal ? 'Note added' : 'Reply sent')->success()->send();
                } catch (HelpdeskRuleViolation $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function assignAction(): Action
    {
        return Action::make('assign')
            ->label('Assign')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('gray')
            ->authorize(fn (Ticket $record): bool => auth()->user()->can('update', $record))
            ->fillForm(fn (Ticket $record): array => ['assigned_to' => $record->assigned_to ?? auth()->id(), 'priority' => $record->priority->value, 'category_id' => $record->category_id])
            ->schema([
                Select::make('assigned_to')->label('Assigned to')->options(fn (): array => self::team())->placeholder('Nobody'),
                Select::make('priority')->options(TicketPriority::class)->required(),
                Select::make('category_id')->label('Category')->options(fn (): array => Category::query()->orderBy('id')->pluck('name', 'id')->all()),
            ])
            ->action(function (array $data, Ticket $record): void {
                $manage = app(ManageTicket::class);
                $manage->assign($record, filled($data['assigned_to']) ? User::query()->find($data['assigned_to']) : null);
                $manage->prioritise($record, TicketPriority::of($data['priority']));
                $manage->categorise($record, filled($data['category_id']) ? Category::query()->find($data['category_id']) : null);
                Notification::make()->title('Ticket updated')->success()->send();
            });
    }

    public static function closeAction(): Action
    {
        return Action::make('close')
            ->label('Close')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->authorize(fn (Ticket $record): bool => auth()->user()->can('update', $record))
            ->visible(fn (Ticket $record): bool => $record->isOpen())
            ->schema([
                Toggle::make('resolved')->label('The issue is resolved')->default(true),
                Toggle::make('lock')->label('Stop further replies')->helperText('Otherwise a reply from the customer or driver reopens the ticket.'),
            ])
            ->action(function (array $data, Ticket $record): void {
                $manage = app(ManageTicket::class);
                $manage->close($record, (bool) $data['resolved']);
                if ((bool) ($data['lock'] ?? false)) {
                    $manage->lock($record, true);
                }
                Notification::make()->title('Ticket closed')->success()->send();
            });
    }

    public static function reopenAction(): Action
    {
        return Action::make('reopen')
            ->label('Reopen')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->authorize(fn (Ticket $record): bool => auth()->user()->can('update', $record))
            ->visible(fn (Ticket $record): bool => ! $record->isOpen())
            ->requiresConfirmation()
            ->action(function (Ticket $record): void {
                $manage = app(ManageTicket::class);
                $manage->reopen($record);
                $manage->lock($record, false);
            });
    }

    public static function archiveAction(): Action
    {
        return Action::make('archive')
            ->label('Archive')
            ->icon(Heroicon::OutlinedArchiveBox)
            ->color('gray')
            ->authorize(fn (Ticket $record): bool => auth()->user()->can('update', $record))
            ->visible(fn (Ticket $record): bool => $record->status !== TicketStatus::Archived)
            ->requiresConfirmation()
            ->modalDescription('Archived tickets are kept but can no longer be replied to.')
            ->action(fn (Ticket $record) => app(ManageTicket::class)->archive($record));
    }

    /** @return array<int, string> staff who can answer tickets */
    public static function team(): array
    {
        return User::permission(Permission::HelpdeskReply)->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTickets::route('/'),
            'create' => CreateTicket::route('/create'),
            'view' => ViewTicket::route('/{record}'),
        ];
    }
}
