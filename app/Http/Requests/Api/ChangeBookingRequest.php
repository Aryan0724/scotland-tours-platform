<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A customer asks for a change; staff approve it in the admin panel. */
final class ChangeBookingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pickup_at' => ['sometimes', 'date', 'after:now'],
            'pickup' => ['sometimes', 'array'],
            'pickup.address' => ['required_with:pickup', 'string', 'max:255'],
            'pickup.latitude' => ['required_with:pickup', 'numeric'],
            'pickup.longitude' => ['required_with:pickup', 'numeric'],
            'dropoff' => ['sometimes', 'array'],
            'dropoff.address' => ['required_with:dropoff', 'string', 'max:255'],
            'dropoff.latitude' => ['required_with:dropoff', 'numeric'],
            'dropoff.longitude' => ['required_with:dropoff', 'numeric'],
            'passengers' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'luggage' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'vehicle_type_id' => ['sometimes', 'integer', Rule::exists('vehicle_types', 'id')->where('is_bookable', true)],
            'flight_number' => ['sometimes', 'nullable', 'string', 'max:12'],
            'extras' => ['sometimes', 'array'],
            'extras.*' => ['integer', 'min:0', 'max:10'],
            'customer_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
