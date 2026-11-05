<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Models\Partner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBookingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...JourneyRules::rules(),
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:120'],
            'customer.email' => ['required', 'email:rfc', 'max:190'],
            'customer.phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9 ()-]{7,}$/'],
            'customer.company' => ['nullable', 'string', 'max:120'],
            'customer.marketing_opt_in' => ['sometimes', 'boolean'],
            'lead_passenger_name' => ['nullable', 'string', 'max:120'],
            'lead_passenger_phone' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only([PaymentMethod::Card, PaymentMethod::PayDriver])],
            'tracking' => ['sometimes', 'array'],
            'tracking.*' => ['nullable', 'string', 'max:255'],
            'accept_terms' => ['accepted'],
        ];
    }

    public function partnerId(): ?int
    {
        $slug = $this->validated('partner');

        return $slug ? Partner::query()->where('booking_slug', $slug)->where('status', PartnerStatus::Active)->value('id') : null;
    }

    public function toBookingData(BookingSource $source, ?int $existingCustomerId = null): BookingData
    {
        $v = $this->validated();
        $partnerId = $this->partnerId();

        return new BookingData(
            journey: JourneyData::fromArray([...$v, 'partner_id' => $partnerId]),
            customer: CustomerData::fromArray([...$v['customer'], 'source' => $source->value]),
            source: $partnerId !== null ? BookingSource::PartnerLink : $source,
            paymentMethod: PaymentMethod::from($v['payment_method']),
            leadPassengerName: $v['lead_passenger_name'] ?? null,
            leadPassengerPhone: $v['lead_passenger_phone'] ?? null,
            customerNotes: $v['notes'] ?? null,
            tracking: array_filter($v['tracking'] ?? []),
            existingCustomerId: $existingCustomerId,
        );
    }
}
