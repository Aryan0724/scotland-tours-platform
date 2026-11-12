<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\Actions\ConfirmContact;
use App\Domain\Auth\Actions\RegisterCustomer;
use App\Domain\Auth\Actions\ResetPasswordWithCode;
use App\Domain\Auth\Actions\SendVerificationCode;
use App\Domain\Auth\Enums\VerificationChannel;
use App\Domain\Auth\Enums\VerificationPurpose;
use App\Domain\Auth\Exceptions\VerificationFailed;
use App\Domain\Auth\Support\Phone;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\IssueTokenRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Propaganistas\LaravelPhone\Rules\Phone as PhoneRule;

/**
 * Accounts for the customer and driver apps (Sanctum tokens).
 *
 * Customers: register → code by email (and SMS if a phone is given) → verify → token.
 * Drivers: accounts are created by the office; they sign in with email and password.
 */
final class AuthController extends BaseApiController
{
    public function register(RegisterRequest $request, RegisterCustomer $register): JsonResponse
    {
        try {
            $result = $register->handle(
                (string) $request->validated('name'),
                (string) $request->validated('email'),
                (string) $request->validated('password'),
                $request->phoneE164(),
                $request->validated('phone_country'),
                $request->ip(),
            );
        } catch (VerificationFailed $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'We have sent you a code. Enter it to finish creating your account.',
            'codes_sent_to' => $result['sent'],
            'warnings' => $result['warnings'],
        ], 201);
    }

    /** Verify the email (returns a token when device_name is sent) or the phone number. */
    public function verify(Request $request, ConfirmContact $confirm): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'channel' => ['required', Rule::in(['email', 'phone'])],
            'code' => ['required', 'string', 'max:10'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $this->customer((string) $data['email']);
        $channel = $data['channel'] === 'phone' ? VerificationChannel::Sms : VerificationChannel::Mail;
        if ($user === null || ($channel === VerificationChannel::Sms && blank($user->phone))) {
            return response()->json(['message' => 'That code has expired or was already used. Ask for a new one.'], 422);
        }

        try {
            $confirm->handle($user, $channel, (string) $data['code']);
        } catch (VerificationFailed $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], 422);
        }

        $payload = ['message' => $channel === VerificationChannel::Mail ? 'Email confirmed.' : 'Mobile number confirmed.', 'user' => $this->profile($user->refresh())];
        if ($channel === VerificationChannel::Mail && filled($data['device_name'] ?? null)) {
            $payload += $this->issueToken($user, (string) $data['device_name'], ['customer']);
        }

        return response()->json($payload);
    }

    public function resend(Request $request, SendVerificationCode $codes): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'channel' => ['required', Rule::in(['email', 'phone'])]]);
        $user = $this->customer((string) $data['email']);
        $generic = response()->json(['message' => 'If there is an account waiting for this code, we have sent a new one.']);

        if ($user === null) {
            return $generic;
        }

        try {
            if ($data['channel'] === 'phone' && $user->phone && $user->phone_verified_at === null) {
                $codes->handle(VerificationChannel::Sms, $user->phone, VerificationPurpose::Verify, $user, $request->ip());
            } elseif ($data['channel'] === 'email' && $user->email_verified_at === null) {
                $codes->handle(VerificationChannel::Mail, $user->email, VerificationPurpose::Verify, $user, $request->ip());
            }
        } catch (VerificationFailed $e) {
            return response()->json(['message' => $e->getMessage(), 'retry_after' => $e->retryAfter], $e->reason === 'too_soon' ? 429 : 422);
        }

        return $generic;
    }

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

        if ($abilities === ['customer'] && $user->email_verified_at === null) {
            return response()->json(['message' => 'Please confirm your email address first. We can send you a new code.', 'verification_required' => 'email'], 403);
        }

        return response()->json($this->issueToken($user, (string) $request->validated('device_name'), $abilities) + ['user' => $this->profile($user)], 201);
    }

    public function forgot(Request $request, ResetPasswordWithCode $reset): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        try {
            $reset->request((string) $data['email'], $request->ip());
        } catch (VerificationFailed) {
            // same answer either way, so the form can't be used to find out who has an account
        }

        return response()->json(['message' => 'If there is an account for this email, we have sent a code to reset the password.']);
    }

    public function reset(Request $request, ResetPasswordWithCode $reset): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'max:10'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        try {
            $reset->reset((string) $data['email'], (string) $data['code'], (string) $data['password']);
        } catch (VerificationFailed $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Your password has been changed. Please sign in again.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    /** Update name or mobile number. A new number has to be verified again. */
    public function updateMe(Request $request, SendVerificationCode $codes): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'phone_country' => ['nullable', 'required_with:phone', 'string', 'size:2'],
            'phone' => ['nullable', 'string', 'max:32', (new PhoneRule)->countryField('phone_country')->mobile()],
        ]);

        if (array_key_exists('name', $data)) {
            $user->name = $data['name'];
        }

        $warning = null;
        if (array_key_exists('phone', $data)) {
            $e164 = Phone::toE164($data['phone'], $data['phone_country'] ?? null);
            if ($e164 !== $user->phone) {
                $user->forceFill(['phone' => $e164, 'phone_country' => $e164 ? strtoupper((string) $data['phone_country']) : null, 'phone_verified_at' => null]);
                if ($e164) {
                    try {
                        $codes->handle(VerificationChannel::Sms, $e164, VerificationPurpose::Verify, $user, $request->ip());
                    } catch (VerificationFailed $e) {
                        $warning = $e->getMessage();
                    }
                }
            }
        }
        $user->save();

        return response()->json(['user' => $this->profile($user), 'warning' => $warning]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(status: 204);
    }

    private function customer(string $email): ?User
    {
        $user = User::query()->where('email', strtolower(trim($email)))->where('is_active', true)->first();

        return $user?->hasRole(Role::Customer->value) ? $user : null;
    }

    /** @param list<string> $abilities @return array<string, mixed> */
    private function issueToken(User $user, string $device, array $abilities): array
    {
        $token = $user->createToken($device, $abilities, now()->addDays(90));
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->save();

        return ['token' => $token->plainTextToken, 'abilities' => $abilities, 'expires_at' => $token->accessToken->expires_at?->toIso8601String()];
    }

    /** @return array<string, mixed> */
    private function profile(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'phone' => $user->phone,
            'phone_country' => $user->phone_country,
            'phone_verified' => $user->phone_verified_at !== null,
        ];
    }
}
