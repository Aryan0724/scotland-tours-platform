<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pricing\Infrastructure\PlaceSearch;
use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /places?q=: suggestions for the pick-up and drop-off fields. */
final class PlaceController extends BaseApiController
{
    public function __invoke(Request $request, PlaceSearch $places): JsonResponse
    {
        $q = (string) $request->validate(['q' => ['required', 'string', 'max:120']])['q'];

        return response()->json(['places' => $places->search($q)]);
    }
}
