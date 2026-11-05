<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Enums\VerificationChannel;
use App\Domain\Auth\Enums\VerificationPurpose;
use App\Models\User;
use App\Support\Auth\Role;

/**
 * Forgotten password for customers and drivers: a code by email, then a new password.
 * Staff reset their password from the admin sign-in page instead.
 */
final readonly class ResetPasswordWithCode
{
    public function __construct(private SendVerificationCode $codes, private VerifyCode $verify) {}

    /** Always looks the same to the caller, whether or not the email has an account. */
    public function request(string $email, ?string $ip = null): void
    {
        $user = $this->appUser($email);
        if ($user !== null) {
            $this->codes->handle(VerificationChannel::Mail, $user->email, VerificationPurpose::Reset, $user, $ip);
        }
    }

    public function reset(string $email, string $code, string $password): User
    {
        $email = strtolower(trim($email));
        $this->verify->handle($email, VerificationPurpose::Reset, $code);

        $user = $this->appUser($email);
        abort_if($user === null, 404);

        // Receiving the code proves they own the email address.
        $user->forceFill(['password' => $password, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $user->tokens()->delete(); // sign out every device

        activity('security')->performedOn($user)->log('Password reset with code');

        return $user;
    }

    private function appUser(string $email): ?User
    {
        $user = User::query()->where('email', strtolower(trim($email)))->where('is_active', true)->first();

        return $user !== null && $user->hasAnyRole([Role::Customer->value, Role::Driver->value]) ? $user : null;
    }
}
