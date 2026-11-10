<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Models;

use App\Domain\Helpdesk\Enums\Party;
use Coderflex\LaravelTicket\Models\Message as PackageMessage;
use Illuminate\Support\Carbon;

/**
 * A reply on a ticket (coderflex/laravel-ticket's message). Internal notes are for staff
 * only and never leave the admin panel.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int $ticket_id
 * @property Party $author_role
 * @property bool $is_internal
 * @property string $message
 * @property Carbon $created_at
 */
class TicketMessage extends PackageMessage
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'ticket_id', 'author_role', 'is_internal', 'message'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'author_role' => Party::class,
            'is_internal' => 'boolean',
        ];
    }

    public function getTable(): string
    {
        return 'helpdesk_ticket_messages';
    }
}
