<x-filament-panels::page>
    <style>
        .inbox { display: grid; grid-template-columns: 340px minmax(0, 1fr) 280px; gap: 16px; height: calc(100vh - 200px); min-height: 480px; }
        @media (max-width: 1280px) { .inbox { grid-template-columns: 300px minmax(0, 1fr); } .inbox-side { display: none; } }
        @media (max-width: 800px) { .inbox { grid-template-columns: 1fr; height: auto; } }
        .inbox-col { border: 1px solid rgb(0 0 0 / .1); border-radius: 12px; background: white; display: flex; flex-direction: column; min-height: 0; }
        .dark .inbox-col { background: rgb(255 255 255 / .03); border-color: rgb(255 255 255 / .1); }
        .inbox-tabs { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px; border-bottom: 1px solid rgb(0 0 0 / .08); }
        .inbox-tab { font-size: 13px; padding: 4px 10px; border-radius: 999px; border: 1px solid rgb(0 0 0 / .12); cursor: pointer; background: transparent; }
        .inbox-tab.on { background: rgb(var(--primary-600)); color: white; border-color: transparent; }
        .inbox-list { overflow-y: auto; flex: 1; }
        .inbox-item { display: block; width: 100%; text-align: left; padding: 10px 12px; border-bottom: 1px solid rgb(0 0 0 / .06); cursor: pointer; background: transparent; }
        .inbox-item:hover { background: rgb(0 0 0 / .03); }
        .inbox-item.on { background: rgb(var(--primary-50)); }
        .dark .inbox-item.on { background: rgb(255 255 255 / .06); }
        .inbox-small { font-size: 12px; opacity: .7; }
        .inbox-head { padding: 12px 14px; border-bottom: 1px solid rgb(0 0 0 / .08); display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .inbox-msgs { flex: 1; overflow-y: auto; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
        .inbox-msg { max-width: 75%; padding: 8px 12px; border-radius: 12px; background: rgb(0 0 0 / .05); white-space: pre-wrap; overflow-wrap: anywhere; }
        .dark .inbox-msg { background: rgb(255 255 255 / .07); }
        .inbox-msg.staff { align-self: flex-end; background: rgb(var(--primary-100)); }
        .dark .inbox-msg.staff { background: rgb(var(--primary-900)); }
        .inbox-msg.driver { border-left: 3px solid rgb(var(--warning-500)); }
        .inbox-msg.customer { border-left: 3px solid rgb(var(--info-500)); }
        .inbox-compose { border-top: 1px solid rgb(0 0 0 / .08); padding: 10px; display: flex; gap: 8px; align-items: flex-end; }
        .inbox-compose textarea { flex: 1; resize: vertical; min-height: 44px; max-height: 200px; border-radius: 8px; border: 1px solid rgb(0 0 0 / .15); padding: 8px 10px; font-size: 14px; background: transparent; }
        .inbox-side dl { padding: 12px 14px; display: grid; gap: 10px; }
        .inbox-side dt { font-size: 12px; opacity: .7; }
        .inbox-empty { margin: auto; text-align: center; opacity: .6; padding: 24px; }
    </style>

    @php
        $threads = $this->threads();
        $counts = $this->counts();
        $thread = $this->selected();
        $messages = $this->messages();
        $canReply = $thread !== null && auth()->user()->can('reply', $thread);
        $canManage = $thread !== null && auth()->user()->can('update', $thread);
    @endphp

    <div class="inbox" wire:poll.5s>
        {{-- Chat list --}}
        <div class="inbox-col">
            <div class="inbox-tabs" role="tablist">
                @foreach (\App\Filament\Pages\ChatInbox::FILTERS as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
                        class="inbox-tab {{ $filter === $key ? 'on' : '' }}" wire:click="setFilter('{{ $key }}')">
                        {{ $label }}@isset($counts[$key]) ({{ $counts[$key] }})@endisset
                    </button>
                @endforeach
            </div>
            <div class="inbox-list">
                @forelse ($threads as $t)
                    <button type="button" class="inbox-item {{ $threadId === $t->id ? 'on' : '' }}" wire:click="open({{ $t->id }})" wire:key="thread-{{ $t->id }}">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                            <strong>{{ $t->title() }}</strong>
                            <span class="inbox-small">{{ $t->last_message_at?->diffForHumans(short: true) }}</span>
                        </div>
                        <div class="inbox-small">{{ $this->subtitle($t) }}</div>
                        <div style="font-size:13px;margin-top:2px">{{ $this->preview($t) }}</div>
                        <div style="display:flex;gap:6px;margin-top:4px">
                            <x-filament::badge :color="$t->kind->getColor()" size="sm">{{ $t->kind->getLabel() }}</x-filament::badge>
                            @if ($t->awaiting_reply && $t->isOpen())
                                <x-filament::badge color="warning" size="sm">Waiting for us</x-filament::badge>
                            @endif
                            @if ($t->assignee)
                                <x-filament::badge color="gray" size="sm">{{ strtok($t->assignee->name, ' ') }}</x-filament::badge>
                            @endif
                        </div>
                    </button>
                @empty
                    <p class="inbox-empty">Nothing here.</p>
                @endforelse
            </div>
        </div>

        {{-- Conversation --}}
        <div class="inbox-col">
            @if ($thread === null)
                <p class="inbox-empty">Choose a chat on the left.</p>
            @else
                <div class="inbox-head">
                    <strong style="margin-right:auto">{{ $thread->title() }}</strong>
                    @if ($canManage)
                        @if ($thread->isOpen())
                            @if ($thread->assigned_to !== auth()->id())
                                <x-filament::button size="sm" color="gray" wire:click="assignToMe">Assign to me</x-filament::button>
                            @endif
                            @if ($thread->awaiting_reply)
                                <x-filament::button size="sm" color="gray" wire:click="markAnswered">Mark as answered</x-filament::button>
                            @endif
                            @if ($thread->kind !== \App\Domain\Helpdesk\Enums\ThreadKind::Trip)
                                <x-filament::button size="sm" color="gray" wire:click="close">Close</x-filament::button>
                            @endif
                        @else
                            <x-filament::button size="sm" color="gray" wire:click="reopen">Reopen</x-filament::button>
                        @endif
                    @endif
                    {{ $this->raiseTicketAction }}
                </div>

                <div class="inbox-msgs" x-data x-init="$el.scrollTop = $el.scrollHeight" x-effect="$el.scrollTop = $el.scrollHeight">
                    @forelse ($messages as $m)
                        <div class="inbox-msg {{ $m['party']->value }}" wire:key="msg-{{ $m['id'] }}" @if ($m['party']->value === 'staff') style="align-self:flex-end" @endif>
                            <div class="inbox-small">{{ $m['name'] }} · {{ $m['party']->getLabel() }} · {{ $m['at'] }}</div>
                            <div>{{ $m['body'] }}</div>
                        </div>
                    @empty
                        <p class="inbox-empty">No messages yet.</p>
                    @endforelse
                </div>

                @if ($canReply && ($thread->isOpen() || $thread->kind === \App\Domain\Helpdesk\Enums\ThreadKind::Trip))
                    <form class="inbox-compose" wire:submit="send">
                        <label for="inbox-reply" class="sr-only">Reply</label>
                        <textarea id="inbox-reply" wire:model="reply" rows="2" maxlength="{{ config('scotland.helpdesk.message_max_length') }}"
                            placeholder="{{ $thread->kind === \App\Domain\Helpdesk\Enums\ThreadKind::Trip ? 'Write to the customer and driver' : 'Write a reply' }}"
                            wire:keydown.ctrl.enter="send" wire:keydown.meta.enter="send"></textarea>
                        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="send">Send</x-filament::button>
                    </form>
                @elseif (! $thread->isOpen())
                    <p class="inbox-small" style="padding:10px 14px">This chat is closed. Reopen it to reply.</p>
                @endif
            @endif
        </div>

        {{-- Details --}}
        <div class="inbox-col inbox-side">
            @if ($thread !== null)
                <dl>
                    @foreach ($this->facts($thread) as $fact)
                        <div>
                            <dt>{{ $fact['label'] }}</dt>
                            <dd>
                                @if ($fact['url'])
                                    <a href="{{ $fact['url'] }}" class="text-primary-600 hover:underline">{{ $fact['value'] }}</a>
                                @else
                                    {{ $fact['value'] }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </div>

</x-filament-panels::page>
