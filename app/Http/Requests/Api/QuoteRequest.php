<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Leave vehicle_type_id out to get a price for every bookable car. */
final class QuoteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return JourneyRules::rules(vehicleRequired: false);
    }
}
