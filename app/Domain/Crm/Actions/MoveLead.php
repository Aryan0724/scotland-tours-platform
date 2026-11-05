<?php

declare(strict_types=1);

namespace App\Domain\Crm\Actions;

use App\Domain\Booking\Models\Booking;
use App\Domain\Crm\Enums\LeadActivityType;
use App\Domain\Crm\Enums\LeadLostReason;
use App\Domain\Crm\Enums\LeadStage;
use App\Domain\Crm\Enums\QuotationStatus;
use App\Domain\Crm\Models\Lead;
use App\Domain\Crm\Models\Quotation;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Moves leads through the pipeline: New, Contacted, Follow-up, Quotation sent,
 * Converted or Lost (with a reason). Every move is written to the lead's activity.
 */
final readonly class MoveLead
{
    public function toStage(Lead $lead, LeadStage $stage, User $actor, ?CarbonInterface $nextFollowUp = null, ?string $note = null): Lead
    {
        if ($lead->stage->isClosed()) {
            throw new DomainException('This lead is closed. Reopen it by creating a new enquiry.');
        }

        if ($stage === LeadStage::Lost || $stage === LeadStage::Converted) {
            throw new DomainException('Use "Mark as lost" or "Convert to booking" to close a lead.');
        }

        $from = $lead->stage;
        $lead->update(['stage' => $stage, 'next_follow_up_at' => $nextFollowUp ?? $lead->next_follow_up_at]);
        $this->log($lead, $actor, LeadActivityType::StageChange, "{$from->getLabel()} → {$stage->getLabel()}".($note ? ": {$note}" : ''));

        return $lead;
    }

    public function markLost(Lead $lead, LeadLostReason $reason, User $actor, ?string $note = null): Lead
    {
        $lead->update([
            'stage' => LeadStage::Lost,
            'lost_reason' => $reason,
            'lost_note' => $note,
            'lost_at' => now(),
            'next_follow_up_at' => null,
        ]);
        $lead->quotations()->whereIn('status', [QuotationStatus::Draft, QuotationStatus::Sent])->update(['status' => QuotationStatus::Declined]);
        $this->log($lead, $actor, LeadActivityType::StageChange, "Marked as lost: {$reason->getLabel()}".($note ? " ({$note})" : ''));

        return $lead;
    }

    public function markConverted(Lead $lead, Booking $booking, User $actor, ?Quotation $quotation = null): Lead
    {
        DB::transaction(function () use ($lead, $booking, $actor, $quotation): void {
            $lead->update([
                'stage' => LeadStage::Converted,
                'converted_booking_id' => $booking->id,
                'converted_at' => now(),
                'customer_id' => $lead->customer_id ?? $booking->customer_id,
                'next_follow_up_at' => null,
            ]);
            $quotation?->update(['status' => QuotationStatus::Accepted]);
            $booking->forceFill(['lead_id' => $lead->id])->save();
            $this->log($lead, $actor, LeadActivityType::StageChange, "Converted: booking {$booking->reference}");
        });

        return $lead;
    }

    public function log(Lead $lead, ?User $actor, LeadActivityType $type, string $body, ?CarbonInterface $at = null): void
    {
        $lead->activities()->create([
            'user_id' => $actor?->id,
            'type' => $type,
            'body' => $body,
            'occurred_at' => $at ?? now(),
        ]);
    }
}
