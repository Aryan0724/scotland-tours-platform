<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalog\Models\VehicleType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin VehicleType */
final class VehicleTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'example_models' => $this->example_models,
            'description' => $this->description,
            'passengers' => $this->passengers,
            'luggage' => $this->luggage,
            'image_url' => $this->imageUrl(),
        ];
    }
}
