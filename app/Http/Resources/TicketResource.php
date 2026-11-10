<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Helpdesk\Models\TicketMessage;
use App\Settings\BusinessSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A ticket as the customer or driver who raised it sees it. Internal notes, priority and the
 * member of staff handling it are never included.
 *
 * @mixin Ticket
 */
final class TicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $business = app(BusinessSettings::class)->name;

        return [
            'reference' => $this->reference,
            'title' => $this->title,
            'category' => $this->category !== null ? ['slug' => $this->category->slug, 'name' => $this->category->name] : null,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->isOpen() ? ($this->awaiting_reply ? 'Waiting for us' : 'Waiting for you') : ($this->is_resolved ? 'Resolved' : 'Closed'),
            ],
            'booking_reference' => $this->booking?->reference,
            'can_reply' => ! $this->is_locked && $this->status->value !== 'archived',
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => ($this->last_reply_at ?? $this->updated_at)?->toIso8601String(),
            'replies' => $this->whenLoaded('publicReplies', fn (): array => $this->publicReplies->map(fn (TicketMessage $m): array => [
                'id' => $m->id,
                'body' => $m->message,
                'from' => $m->author_role->value,
                'from_name' => $m->author_role->value === 'staff' ? $business : null,
                'mine' => $m->user_id !== null && $m->user_id === $request->user()?->id,
                'sent_at' => $m->created_at->toIso8601String(),
            ])->values()->all()),
        ];
    }
}
