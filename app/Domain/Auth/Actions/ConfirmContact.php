<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Enums\VerificationChannel;
use App\Domain\Auth\Enums\VerificationPurpose;
use App\Models\User;

/** Marks a user's email or phone as verified from a code, and links their trips. */
final readonly class ConfirmContact
{
    public function __construct(private VerifyCode $verify, private LinkCustomerAccount $link) {}

    public function handle(User $user, VerificationChannel $channel, string $code): User
    {
        $destination = $channel === VerificationChannel::Mail ? $user->email : (string) $user->phone;
        $this->verify->handle($destination, VerificationPurpose::Verify, $code);

        $user->forceFill($channel === VerificationChannel::Mail ? ['email_verified_at' => now()] : ['phone_verified_at' => now()])->save();

        if ($user->email_verified_at !== null) {
            $this->link->handle($user->refresh());
        }

        activity('security')->performedOn($user)->withProperties(['channel' => $channel->value])->log('Contact verified');

        return $user;
    }
}
