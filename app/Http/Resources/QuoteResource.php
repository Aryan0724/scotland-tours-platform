<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Pricing\Engine\FareLine;
use App\Domain\Pricing\Engine\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read array{quote: Quote, vehicle: VehicleType} $resource */
final class QuoteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $quote = $this->resource['quote'];
        $vehicle = $this->resource['vehicle'];

        return [
            'vehicle_type' => VehicleTypeResource::make($vehicle),
            'total' => ['pence' => $quote->total->pence, 'formatted' => $quote->total->format()],
            'tax' => ['pence' => $quote->tax->pence, 'included' => $quote->taxIncluded],
            'lines' => array_map(static fn (FareLine $l): array => ['type' => $l->type->value, 'label' => $l->label, 'pence' => $l->amount->pence, 'formatted' => $l->amount->format()], $quote->lines),
            'free_waiting_minutes' => $quote->freeWaitingMinutes,
            'estimated_minutes' => $quote->outwardLeg?->minutes,
            'estimated_miles' => $quote->outwardLeg?->miles,
            'promo' => [
                'applied' => $quote->promo->applied,
                'message' => $quote->promo->rejectionReason,
            ],
        ];
    }
}
