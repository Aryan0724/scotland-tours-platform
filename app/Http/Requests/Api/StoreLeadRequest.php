<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Domain\Crm\Enums\LeadService;
use App\Domain\Crm\Enums\LeadSource;
use App\Domain\Crm\Enums\LeadType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Website enquiry, quote and partner-application forms. */
final class StoreLeadRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required_without:phone', 'nullable', 'email', 'max:190'],
            'phone' => ['required_without:email', 'nullable', 'string', 'max:32'],
            'company' => ['nullable', 'string', 'max:120'],
            'type' => ['sometimes', Rule::enum(LeadType::class)],
            'service' => ['nullable', Rule::enum(LeadService::class)],
            'source' => ['sometimes', Rule::enum(LeadSource::class)->only([LeadSource::Website, LeadSource::GoogleAds, LeadSource::MetaAds, LeadSource::Referral])],
            'campaign' => ['nullable', 'string', 'max:120'],
            'travel_date' => ['nullable', 'date', 'after_or_equal:today'],
            'passengers' => ['nullable', 'integer', 'min:1', 'max:500'],
            'message' => ['required', 'string', 'max:3000'],
            'tracking' => ['sometimes', 'array'],
            'tracking.*' => ['nullable', 'string', 'max:255'],
            'website' => ['prohibited'], // honeypot: real people leave it empty
        ];
    }
}
