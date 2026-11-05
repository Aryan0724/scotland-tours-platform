<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Enums\VerificationChannel;
use App\Domain\Auth\Enums\VerificationPurpose;
use App\Domain\Auth\Exceptions\VerificationFailed;
use App\Domain\Auth\Models\VerificationCode;
use App\Domain\Auth\Notifications\VerificationCodeMail;
use App\Domain\Messaging\Sms\SmsFailed;
use App\Domain\Messaging\Sms\SmsManager;
use App\Models\User;
use App\Settings\BusinessSettings;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/**
 * Creates a fresh code for an email address or phone number and sends it. Earlier unused
 * codes for the same destination stop working. A new code can only be asked for after the
 * wait set in Settings, so nobody can flood an inbox or run up an SMS bill.
 */
final readonly class SendVerificationCode
{
    public function __construct(private IntegrationSettings $settings, private SmsManager $sms) {}

    public function handle(VerificationChannel $channel, string $destination, VerificationPurpose $purpose, ?User $user = null, ?string $ip = null): void
    {
        $last = VerificationCode::query()->where('destination', $destination)->where('purpose', $purpose)->latest('id')->first();
        if ($last !== null && $last->created_at->diffInSeconds(now()) < $this->settings->code_resend_seconds) {
            throw VerificationFailed::tooSoon((int) ceil($this->settings->code_resend_seconds - $last->created_at->diffInSeconds(now())));
        }

        if ($channel === VerificationChannel::Sms && $this->settings->sms_provider === 'log' && app()->isProduction()) {
            throw VerificationFailed::smsUnavailable();
        }

        $code = $this->generate();

        VerificationCode::query()->where('destination', $destination)->where('purpose', $purpose)->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        VerificationCode::query()->create([
            'user_id' => $user?->id,
            'channel' => $channel,
            'destination' => $destination,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes($this->settings->code_ttl_minutes),
            'ip' => $ip,
        ]);

        if ($channel === VerificationChannel::Mail) {
            Notification::route('mail', $destination)->notify(new VerificationCodeMail($code, $purpose, $this->settings->code_ttl_minutes));

            return;
        }

        $name = app(BusinessSettings::class)->name;
        try {
            $this->sms->send($destination, "{$code} is your {$name} code. It expires in {$this->settings->code_ttl_minutes} minutes. Don't share it.");
        } catch (SmsFailed $e) {
            report($e);

            throw VerificationFailed::smsUnavailable();
        }
    }

    private function generate(): string
    {
        $length = max(4, min(8, $this->settings->code_length));

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }
}
