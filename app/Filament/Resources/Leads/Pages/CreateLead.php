<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Domain\Crm\Actions\CaptureLead;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Leads typed in by staff go through the same action as website enquiries. */
class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $assignee = filled($data['assigned_to'] ?? null) ? User::query()->find($data['assigned_to']) : auth()->user();
        unset($data['assigned_to']);
        $followUp = $data['next_follow_up_at'] ?? null;
        unset($data['next_follow_up_at']);

        $lead = app(CaptureLead::class)->handle($data, $assignee);
        if (filled($followUp)) {
            $lead->update(['next_follow_up_at' => $followUp]);
        }

        return $lead;
    }

    protected function getRedirectUrl(): string
    {
        return LeadResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
