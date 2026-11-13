<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Messaging\Models\DeviceToken;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Register and remove FCM device tokens for push notifications. Both the customer
 * and driver apps call these endpoints on sign-in and sign-out.
 */
final class DeviceTokenController extends Controller
{
    /**
     * Register or refresh a device token. If the same token already exists for this
     * user it is touched; if it belongs to another user it is reassigned (a device
     * can only be signed into one account at a time).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:500'],
            'platform' => ['required', Rule::in(['ios', 'android'])],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        // Upsert: move the token to this user if another user had it.
        $deviceToken = DeviceToken::query()->where('token', $data['token'])->first();

        if ($deviceToken !== null) {
            $deviceToken->update([
                'user_id' => $request->user()->id,
                'platform' => $data['platform'],
                'device_name' => $data['device_name'] ?? $deviceToken->device_name,
            ]);
        } else {
            $deviceToken = DeviceToken::query()->create([
                'user_id' => $request->user()->id,
                'token' => $data['token'],
                'platform' => $data['platform'],
                'device_name' => $data['device_name'] ?? null,
            ]);
        }

        return response()->json([
            'id' => $deviceToken->id,
            'message' => 'Device token registered.',
        ], 201);
    }

    /** Remove a device token (called on sign-out). */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:500'],
        ]);

        DeviceToken::query()
            ->where('user_id', $request->user()->id)
            ->where('token', $data['token'])
            ->delete();

        return response()->json(['message' => 'Device token removed.']);
    }
}
