<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLead extends ViewRecord
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LeadResource::convertAction(),
            LeadResource::moveAction(),
            LeadResource::logAction(),
            ActionGroup::make([
                EditAction::make(),
                LeadResource::lostAction(),
            ]),
        ];
    }
}
