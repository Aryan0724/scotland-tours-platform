<?php

declare(strict_types=1);

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Enums\LeadActivityType;
use App\Domain\Crm\Enums\LeadSource;
use App\Domain\Crm\Enums\LeadStage;
use App\Domain\Crm\Events\LeadCaptured;
use App\Domain\Crm\Models\Lead;
use App\Domain\Customer\Models\Customer;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Saves a new lead with its source and campaign, links it to an existing customer when
 * the email matches, and assigns it to a sales executive in turn (round robin).
 */
final readonly class CaptureLead
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, ?User $assignTo = null): Lead
    {
        return DB::transaction(function () use ($data, $assignTo): Lead {
            $email = isset($data['email']) ? strtolower(trim((string) $data['email'])) : null;

            $lead = Lead::query()->create([
                ...$data,
                'email' => $email,
                'source' => $data['source'] ?? LeadSource::Website,
                'stage' => LeadStage::New,
                'customer_id' => $email ? Customer::query()->where('email', $email)->value('id') : null,
                'assigned_to' => ($assignTo ?? $this->nextSalesExecutive())?->id,
                'next_follow_up_at' => now()->addHour(),
            ]);

            $lead->activities()->create([
                'type' => LeadActivityType::Note,
                'body' => 'Lead received from '.$lead->source->getLabel().($lead->campaign ? " ({$lead->campaign})" : ''),
                'occurred_at' => now(),
            ]);

            DB::afterCommit(fn () => event(new LeadCaptured($lead)));

            return $lead;
        });
    }

    /** Round robin across active sales executives. */
    private function nextSalesExecutive(): ?User
    {
        $team = User::role(Role::SalesExecutive->value)->where('is_active', true)->orderBy('id')->pluck('id')->values();
        if ($team->isEmpty()) {
            return null;
        }

        $index = (int) Cache::increment('crm:round-robin') % $team->count();

        return User::query()->find($team[$index]);
    }
}
