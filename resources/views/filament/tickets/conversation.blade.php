@php
    /** @var \App\Domain\Helpdesk\Models\Ticket $ticket */
    $ticket = $getRecord();
    $replies = $ticket->replies()->with('user')->get();
@endphp

<div style="display:flex;flex-direction:column;gap:12px">
    @forelse ($replies as $reply)
        <div wire:key="reply-{{ $reply->id }}"
            style="border-radius:10px;padding:10px 14px;border:1px solid rgb(0 0 0 / .08);{{ $reply->is_internal ? 'background:rgb(250 204 21 / .12);border-style:dashed' : ($reply->author_role->value === 'staff' ? 'background:rgb(var(--primary-50))' : '') }}">
            <div style="display:flex;gap:8px;align-items:center;font-size:12px;opacity:.75;margin-bottom:4px">
                <strong>{{ $reply->user?->name ?? $reply->author_role->getLabel() }}</strong>
                <x-filament::badge :color="$reply->author_role->getColor()" size="sm">{{ $reply->author_role->getLabel() }}</x-filament::badge>
                @if ($reply->is_internal)
                    <x-filament::badge color="warning" size="sm">Internal note</x-filament::badge>
                @endif
                <span style="margin-left:auto">{{ $reply->created_at->timezone(config('app.timezone'))->format('D j M Y, H:i') }}</span>
            </div>
            <div style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $reply->message }}</div>
        </div>
    @empty
        <p style="opacity:.6">No messages.</p>
    @endforelse
</div>
