<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Concerns\RefreshesRecordAfterActions;
use App\Filament\Resources\Tickets\TicketResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewTicket extends ViewRecord
{
    use RefreshesRecordAfterActions;

    protected static string $resource = TicketResource::class;

    public function getTitle(): string
    {
        return 'Ticket '.$this->getRecord()->getAttribute('reference');
    }

    protected function getHeaderActions(): array
    {
        return $this->refreshingRecord([
            TicketResource::replyAction(),
            TicketResource::replyAction(internal: true),
            TicketResource::assignAction(),
            TicketResource::closeAction(),
            TicketResource::reopenAction(),
            ActionGroup::make([
                TicketResource::archiveAction(),
            ]),
        ]);
    }
}
