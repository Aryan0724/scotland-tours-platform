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
        $max = $this->settings->code_max_attempts;

        // The transaction returns an outcome instead of throwing: an exception inside it would roll
        // back the attempt counter, and wrong guesses would never use up the code.
        [$outcome, $record] = DB::transaction(function () use ($destination, $purpose, $code, $max): array {
            /** @var VerificationCode|null $record */
            $record = VerificationCode::query()->active()->where('destination', $destination)->where('purpose', $purpose)
                ->latest('id')->lockForUpdate()->first();

            if ($record === null || $record->attempts >= $max) {
                return ['expired', $record];
            }

            if (! Hash::check(preg_replace('/\D/', '', $code) ?? '', $record->code_hash)) {
                $record->increment('attempts');

                return ['wrong', $record];
            }

            $record->forceFill(['consumed_at' => now()])->save();

            return ['ok', $record];
        });

        return match ($outcome) {
            'expired' => throw VerificationFailed::expired(),
            'wrong' => throw VerificationFailed::wrongCode(max(0, $max - $record->attempts)),
            default => $record,
        };
    }
}
