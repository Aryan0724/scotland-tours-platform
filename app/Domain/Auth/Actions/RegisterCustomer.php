<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Enums\VerificationChannel;
use App\Domain\Auth\Enums\VerificationPurpose;
use App\Domain\Auth\Exceptions\VerificationFailed;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Support\Facades\DB;

/**
 * Customer sign-up for the website and the customer app. The account works for booking
 * straight away; it is linked to existing trips once the email address is verified.
 * A phone number is optional and, when given, gets its own code by SMS.
 */
final readonly class RegisterCustomer
{
    public function __construct(private SendVerificationCode $codes) {}

    /** @return array{user: User, sent: list<string>, warnings: list<string>} */
    public function handle(string $name, string $email, string $password, ?string $phoneE164, ?string $phoneCountry, ?string $ip = null): array
    {
        $user = DB::transaction(function () use ($name, $email, $password, $phoneE164, $phoneCountry): User {
            $user = User::query()->create([
                'name' => trim($name),
                'email' => strtolower(trim($email)),
                'password' => $password,
                'is_active' => true,
            ]);
            $user->forceFill(['phone' => $phoneE164, 'phone_country' => $phoneE164 ? strtoupper((string) $phoneCountry) : null])->save();
            $user->assignRole(Role::Customer->value);

            return $user;
        });

        $sent = [];
        $warnings = [];
        $this->codes->handle(VerificationChannel::Mail, $user->email, VerificationPurpose::Verify, $user, $ip);
        $sent[] = 'email';

        if ($phoneE164 !== null) {
            try {
                $this->codes->handle(VerificationChannel::Sms, $phoneE164, VerificationPurpose::Verify, $user, $ip);
                $sent[] = 'phone';
            } catch (VerificationFailed $e) {
                $warnings[] = $e->getMessage(); // the account still works; the phone can be verified later
            }
        }

        activity('security')->performedOn($user)->withProperties(['ip' => $ip])->log('Customer signed up');

        return ['user' => $user, 'sent' => $sent, 'warnings' => $warnings];
    }
}
