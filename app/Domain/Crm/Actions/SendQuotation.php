<?php

declare(strict_types=1);

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Enums\LeadActivityType;
use App\Domain\Crm\Enums\LeadStage;
use App\Domain\Crm\Enums\QuotationStatus;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Crm\Notifications\QuotationNotification;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Notification;

/** Emails a quotation to the lead, marks it sent and moves the lead to "Quotation sent". */
final readonly class SendQuotation
{
    public function __construct(private MoveLead $moveLead) {}

    public function handle(Quotation $quotation, User $actor): Quotation
    {
        $lead = $quotation->lead;
        if (blank($lead->email)) {
            throw new DomainException('This lead has no email address.');
        }
        if (in_array($quotation->status, [QuotationStatus::Accepted, QuotationStatus::Declined, QuotationStatus::Expired], true)) {
            throw new DomainException('This quotation is closed.');
        }

        Notification::route('mail', $lead->email)->notify(new QuotationNotification($quotation));

        $quotation->forceFill(['status' => QuotationStatus::Sent, 'sent_at' => now()])->save();
        $this->moveLead->log($lead, $actor, LeadActivityType::Email, "Quotation {$quotation->number} sent to {$lead->email}");

        if (! $lead->stage->isClosed() && $lead->stage !== LeadStage::QuotationSent) {
            $this->moveLead->toStage($lead, LeadStage::QuotationSent, $actor, now()->addDays(2));
        }

        return $quotation;
    }
}
