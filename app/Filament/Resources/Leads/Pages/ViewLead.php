<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Concerns\RefreshesRecordAfterActions;
use App\Filament\Resources\Leads\LeadResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLead extends ViewRecord
{
    use RefreshesRecordAfterActions;

    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return $this->refreshingRecord([
            LeadResource::convertAction(),
            LeadResource::moveAction(),
            LeadResource::logAction(),
            ActionGroup::make([
                EditAction::make(),
                LeadResource::lostAction(),
            ]),
        ]);
    }
}
