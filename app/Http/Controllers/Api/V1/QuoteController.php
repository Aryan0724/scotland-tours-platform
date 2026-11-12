<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Actions\QuoteJourney;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Models\Partner;
use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\QuoteRequest;
use App\Http\Resources\QuoteResource;
use Illuminate\Http\JsonResponse;

/**
 * Prices a journey with the same engine staff use. Without vehicle_type_id it returns one
 * price per bookable car that fits the group, cheapest first, for the "choose your car" step.
 */
final class QuoteController extends BaseApiController
{
    public function __invoke(QuoteRequest $request, QuoteJourney $quotes): JsonResponse
    {
        $input = $request->validated();
        $partnerId = isset($input['partner'])
            ? Partner::query()->where('booking_slug', $input['partner'])->where('status', PartnerStatus::Active)->value('id')
            : null;

        $types = VehicleType::query()->where('is_bookable', true)
            ->when($input['vehicle_type_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->where('passengers', '>=', (int) $input['passengers'])
            ->orderBy('sort_order')
            ->get();

        $results = [];
        $problem = null;
        foreach ($types as $type) {
            try {
                $quote = $quotes->handle(JourneyData::fromArray([...$input, 'vehicle_type_id' => $type->id, 'partner_id' => $partnerId]))['quote'];
                $results[] = ['quote' => $quote, 'vehicle' => $type];
            } catch (UnquotableJourney|BookingRuleViolation $e) {
                $problem ??= $e->getMessage();
            }
        }

        if ($results === []) {
            return response()->json([
                'message' => $problem ?? 'No car is available for this group size. Send us an enquiry and we will quote.',
                'quotes' => [],
            ], 422);
        }

        usort($results, fn (array $a, array $b): int => $a['quote']->total->pence <=> $b['quote']->total->pence);

        return response()->json(['quotes' => QuoteResource::collection($results)->resolve($request)]);
    }
}
