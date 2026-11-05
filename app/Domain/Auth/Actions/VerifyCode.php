<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Enums\VerificationPurpose;
use App\Domain\Auth\Exceptions\VerificationFailed;
use App\Domain\Auth\Models\VerificationCode;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Checks a code. Each code allows a limited number of tries, then a new one is needed. */
final readonly class VerifyCode
{
    public function __construct(private IntegrationSettings $settings) {}

    public function handle(string $destination, VerificationPurpose $purpose, string $code): VerificationCode
    {
        return DB::transaction(function () use ($destination, $purpose, $code): VerificationCode {
            /** @var VerificationCode|null $record */
            $record = VerificationCode::query()->active()->where('destination', $destination)->where('purpose', $purpose)
                ->latest('id')->lockForUpdate()->first();

            if ($record === null || $record->attempts >= $this->settings->code_max_attempts) {
                throw VerificationFailed::expired();
            }

            if (! Hash::check(preg_replace('/\D/', '', $code) ?? '', $record->code_hash)) {
                $record->increment('attempts');

                throw VerificationFailed::wrongCode($this->settings->code_max_attempts - $record->attempts);
            }

            $record->forceFill(['consumed_at' => now()])->save();

            return $record;
        });
    }
}
