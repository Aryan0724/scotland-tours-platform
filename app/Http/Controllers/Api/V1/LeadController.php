<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Crm\Actions\CaptureLead;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\StoreLeadRequest;
use Illuminate\Http\JsonResponse;

/** Enquiry, quote request and partner application forms on the website. */
final class LeadController extends BaseApiController
{
    public function __invoke(StoreLeadRequest $request, CaptureLead $capture): JsonResponse
    {
        $data = $request->safe()->except(['website']);
        $capture->handle($data);

        return $this->createdResponse(null, 'Thank you. We will be in touch within a few hours.');
    }
}
