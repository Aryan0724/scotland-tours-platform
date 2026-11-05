<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Domain\Pricing\Engine\ServiceType;
use Illuminate\Validation\Rule;

/** Validation shared by the quote and booking endpoints. */
final class JourneyRules
{
    /** @return array<string, mixed> */
    public static function rules(bool $vehicleRequired = true): array
    {
        $place = static fn (string $end, bool $required): array => [
            $end => [$required ? 'required' : 'nullable', 'array'],
            "{$end}.location_id" => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            "{$end}.address" => ["required_without:{$end}.location_id", 'nullable', 'string', 'max:255'],
            "{$end}.postcode" => ['nullable', 'string', 'max:16'],
            "{$end}.latitude" => ["required_without:{$end}.location_id", 'nullable', 'numeric', 'between:-90,90'],
            "{$end}.longitude" => ["required_without:{$end}.location_id", 'nullable', 'numeric', 'between:-180,180'],
        ];

        return [
            'service' => ['sometimes', Rule::enum(ServiceType::class)->only([ServiceType::Transfer, ServiceType::Hourly])],
            'vehicle_type_id' => [$vehicleRequired ? 'required' : 'nullable', 'integer', Rule::exists('vehicle_types', 'id')->where('is_bookable', true)],
            ...$place('pickup', true),
            ...$place('dropoff', false),
            'dropoff' => ['required_unless:service,hourly', 'nullable', 'array'],
            'pickup_at' => ['required', 'date', 'after:now'],
            'passengers' => ['required', 'integer', 'min:1', 'max:60'],
            'luggage' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'hours' => ['required_if:service,hourly', 'nullable', 'integer', 'min:1', 'max:24'],
            'return_journey' => ['sometimes', 'boolean'],
            'return_at' => ['required_if_accepted:return_journey', 'nullable', 'date', 'after:pickup_at'],
            'extras' => ['sometimes', 'array'],
            'extras.*' => ['integer', 'min:0', 'max:10'],
            'extra_stops' => ['sometimes', 'integer', 'min:0', 'max:5'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'partner' => ['nullable', 'string', 'max:64'], // booking-link slug
            'flight_number' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9 ]+$/'],
            'return_flight_number' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9 ]+$/'],
        ];
    }
}
