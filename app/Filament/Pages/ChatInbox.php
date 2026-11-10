<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Helpdesk\Actions\ManageChat;
use App\Domain\Helpdesk\Actions\MarkChatRead;
use App\Domain\Helpdesk\Actions\RaiseTicket;
use App\Domain\Helpdesk\Actions\SendChatMessage;
use App\Domain\Helpdesk\Enums\Party;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Enums\ThreadStatus;
use App\Domain\Helpdesk\Enums\TicketPriority;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Helpdesk\Support\Participants;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Drivers\DriverResource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Support\NavigationGroup;
use App\Models\User;
use App\Support\Auth\Permission;
use BackedEnum;
use Coderflex\LaravelTicket\Models\Category;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Musonza\Chat\Models\Message;
use UnitEnum;

/**
 * Every chat in one place: customers and drivers writing to the office, and trip chats
 * between a customer and their driver (which the office can read and join). The list and the
 * open chat refresh every few seconds. A chat that needs following up becomes a ticket.
 */
class ChatInbox extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Bookings;

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Chats';

    protected static ?string $slug = 'chats';

    protected string $view = 'filament.pages.chat-inbox';

    protected Width|string|null $maxContentWidth = Width::Full;

    public const FILTERS = [
        'waiting' => 'Waiting for us',
        'mine' => 'Assigned to me',
        'open' => 'All open',
        'trips' => 'Trip chats',
        'closed' => 'Closed',
    ];

    #[Url(as: 'show')]
    public string $filter = 'waiting';

    #[Url(as: 'chat')]
    public ?int $threadId = null;

    public string $reply = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(Permission::HelpdeskView);
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = ChatThread::query()->awaitingReply()->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Chats waiting for a reply';
    }

    /** @return Collection<int, ChatThread> */
    public function threads(): Collection
    {
        $query = ChatThread::query()->with(['booking', 'customer', 'driver', 'assignee']);

        match ($this->filter) {
            'mine' => $query->open()->where('assigned_to', auth()->id()),
            'open' => $query->open()->where('kind', '!=', ThreadKind::Trip),
            'trips' => $query->where('kind', ThreadKind::Trip)->whereNotNull('last_message_at'),
            'closed' => $query->where('status', ThreadStatus::Closed),
            default => $query->awaitingReply(),
        };

        return $query->orderByDesc('last_message_at')->orderByDesc('id')->limit(100)->get();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        return [
            'waiting' => ChatThread::query()->awaitingReply()->count(),
            'mine' => ChatThread::query()->open()->where('assigned_to', auth()->id())->count(),
        ];
    }

    public function selected(): ?ChatThread
    {
        if ($this->threadId === null) {
            return null;
        }

        return ChatThread::query()->with(['booking', 'customer', 'driver', 'assignee', 'tickets'])->find($this->threadId);
    }

    /** @return list<array{id: int, body: string, party: Party, name: string, mine: bool, at: string}> */
    public function messages(): array
    {
        $thread = $this->selected();
        if ($thread === null) {
            return [];
        }

        $me = auth()->user();

        return Message::query()
            ->where('conversation_id', $thread->conversation_id)
            ->with('participation.messageable')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->reverse()
            ->map(function (Message $m) use ($me): array {
                $author = $m->participation?->messageable;

                return [
                    'id' => (int) $m->getKey(),
                    'body' => (string) $m->body,
                    'party' => $author !== null ? Participants::partyOf($author) : Party::Staff,
                    'name' => match (true) {
                        $author === null => 'Former participant',
                        $author instanceof User => $author->name,
                        default => (string) ($author->name ?? ''),
                    },
                    'mine' => $author instanceof User && $author->is($me),
                    'at' => $m->created_at?->timezone(config('app.timezone'))->format('D j M, H:i') ?? '',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Links to the records behind the chat, for the side panel.
     *
     * @return list<array{label: string, value: string, url: string|null}>
     */
    public function facts(ChatThread $thread): array
    {
        $facts = [['label' => 'Type', 'value' => $thread->kind->getLabel(), 'url' => null]];

        if ($thread->customer !== null) {
            $facts[] = ['label' => 'Customer', 'value' => trim($thread->customer->name.' · '.($thread->customer->phone ?? '')), 'url' => CustomerResource::getUrl('view', ['record' => $thread->customer])];
        }
        if ($thread->driver !== null) {
            $facts[] = ['label' => 'Driver', 'value' => trim($thread->driver->name.' · '.($thread->driver->phone ?? '')), 'url' => DriverResource::getUrl('view', ['record' => $thread->driver])];
        }
        if ($thread->booking !== null) {
            /** @var BookingStatus $status */
            $status = $thread->booking->status;
            $facts[] = [
                'label' => 'Booking',
                'value' => $thread->booking->reference.' · '.$thread->booking->pickup_at->timezone(config('app.timezone'))->format('D j M, H:i').' · '.$status->getLabel(),
                'url' => BookingResource::getUrl('view', ['record' => $thread->booking]),
            ];
        }
        $facts[] = ['label' => 'Assigned to', 'value' => $thread->assignee?->name ?? 'Nobody', 'url' => null];
        foreach ($thread->tickets as $ticket) {
            $facts[] = ['label' => 'Ticket', 'value' => $ticket->reference.' · '.$ticket->status->getLabel(), 'url' => TicketResource::getUrl('view', ['record' => $ticket])];
        }

        return $facts;
    }

    public function setFilter(string $filter): void
    {
        $this->filter = array_key_exists($filter, self::FILTERS) ? $filter : 'waiting';
    }

    public function open(int $threadId): void
    {
        $this->threadId = $threadId;
        $this->reply = '';

        if (($thread = $this->selected()) !== null) {
            app(MarkChatRead::class)->handle($thread, auth()->user());
        }
    }

    public function send(): void
    {
        $thread = $this->selected();
        $user = auth()->user();
        if ($thread === null || ! $user->can('reply', $thread)) {
            return;
        }

        try {
            app(SendChatMessage::class)->handle($thread, $user, $this->reply);
            $this->reply = '';
        } catch (HelpdeskRuleViolation $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function assignToMe(): void
    {
        $this->manage(fn (ManageChat $m, ChatThread $t, User $u) => $m->assign($t, $u, $u));
    }

    public function markAnswered(): void
    {
        $this->manage(fn (ManageChat $m, ChatThread $t, User $u) => $m->markAnswered($t, $u));
    }

    public function close(): void
    {
        $this->manage(fn (ManageChat $m, ChatThread $t, User $u) => $m->close($t, $u));
    }

    public function reopen(): void
    {
        $this->manage(fn (ManageChat $m, ChatThread $t, User $u) => $m->reopen($t, $u));
    }

    /** Turn the open chat into a ticket, with the last messages as the description. */
    public function raiseTicketAction(): Action
    {
        return Action::make('raiseTicket')
            ->label('Raise a ticket')
            ->icon(Heroicon::OutlinedTicket)
            ->color('gray')
            ->visible(fn (): bool => $this->selected() !== null && (bool) auth()->user()?->can('create', Ticket::class))
            ->fillForm(fn (): array => [
                'title' => $this->selected()?->booking !== null ? 'About booking '.$this->selected()->booking->reference : '',
                'priority' => TicketPriority::Normal->value,
                'description' => collect($this->messages())->take(-6)->map(fn (array $m): string => "{$m['name']} ({$m['at']}): {$m['body']}")->implode("\n"),
            ])
            ->schema([
                Select::make('category_id')->label('Category')->options(fn (): array => Category::query()->orderBy('id')->pluck('name', 'id')->all())->required(),
                TextInput::make('title')->required()->maxLength(180),
                Select::make('priority')->options(TicketPriority::class)->required(),
                Textarea::make('description')->rows(6)->required(),
            ])
            ->action(function (array $data): void {
                $thread = $this->selected();
                if ($thread === null) {
                    return;
                }

                $ticket = app(RaiseTicket::class)->handle(
                    raisedBy: auth()->user(),
                    source: Party::Staff,
                    title: (string) $data['title'],
                    description: (string) $data['description'],
                    category: Category::query()->find($data['category_id']),
                    customer: $thread->customer,
                    driver: $thread->driver,
                    thread: $thread,
                    priority: TicketPriority::from((string) $data['priority']),
                );

                Notification::make()->title("Ticket {$ticket->reference} raised")->success()
                    ->actions([Action::make('open')->label('Open ticket')->url(TicketResource::getUrl('view', ['record' => $ticket]))])
                    ->send();
            });
    }

    /** @param \Closure(ManageChat, ChatThread, User): void $do */
    private function manage(\Closure $do): void
    {
        $thread = $this->selected();
        $user = auth()->user();
        if ($thread === null || ! $user->can('update', $thread)) {
            Notification::make()->title('You cannot change this chat.')->danger()->send();

            return;
        }

        $do(app(ManageChat::class), $thread, $user);
    }

    /** One line for the list: who and what about. */
    public function subtitle(ChatThread $thread): string
    {
        $parts = match ($thread->kind) {
            ThreadKind::Trip => [$thread->customer?->name, $thread->driver !== null ? 'driver '.$thread->driver->first_name : null],
            default => [$thread->booking?->reference],
        };

        return implode(' · ', array_filter($parts));
    }

    public function preview(ChatThread $thread): string
    {
        $who = $thread->last_message_by?->getLabel();

        return $thread->last_message_preview !== null ? Str::limit(($who !== null ? "{$who}: " : '').$thread->last_message_preview, 90) : 'No messages yet';
    }
}
