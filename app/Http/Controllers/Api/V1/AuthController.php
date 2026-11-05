<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IssueTokenRequest;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Sanctum tokens for the customer and driver apps. A token carries the abilities of the
 * account's role ("driver" or "customer"); staff use the admin panel, not tokens.
 */
final class AuthController extends Controller
{
    public function token(IssueTokenRequest $request): JsonResponse
    {
        $user = User::query()->where('email', strtolower((string) $request->validated('email')))->first();

        if ($user === null || ! $user->is_active || ! Hash::check((string) $request->validated('password'), $user->password)) {
            activity('security')->withProperties(['email' => $request->validated('email'), 'ip' => $request->ip(), 'channel' => 'api'])->log('Failed sign-in');

            throw ValidationException::withMessages(['email' => 'These details do not match our records.']);
        }

        $abilities = match (true) {
            $user->hasRole(Role::Driver->value) && $user->driver !== null => ['driver'],
            $user->hasRole(Role::Customer->value) => ['customer'],
            default => [],
        };

        if ($abilities === []) {
            throw ValidationException::withMessages(['email' => 'This account cannot use the app. Staff sign in to the admin panel.']);
        }

        $token = $user->createToken((string) $request->validated('device_name'), $abilities, now()->addDays(90));
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();

        return response()->json([
            'token' => $token->plainTextToken,
            'abilities' => $abilities,
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => ['name' => $user->name, 'email' => $user->email],
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(status: 204);
    }
}
