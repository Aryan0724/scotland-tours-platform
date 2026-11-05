<?php

declare(strict_types=1);

namespace App\Domain\Auth\Exceptions;

use RuntimeException;

/** Messages are safe to show to the person signing up. */
final class VerificationFailed extends RuntimeException
{
    public function __construct(string $message, public readonly string $reason = 'invalid', public readonly ?int $retryAfter = null)
    {
        parent::__construct($message);
    }

    public static function wrongCode(int $attemptsLeft): self
    {
        return new self($attemptsLeft > 0
            ? "That code isn't right. You have {$attemptsLeft} ".str('try')->plural($attemptsLeft).' left.'
            : "That code isn't right. Ask for a new one.", 'wrong_code');
    }

    public static function expired(): self
    {
        return new self('That code has expired or was already used. Ask for a new one.', 'expired');
    }

    public static function tooSoon(int $seconds): self
    {
        return new self("Please wait {$seconds} seconds before asking for another code.", 'too_soon', $seconds);
    }

    public static function smsUnavailable(): self
    {
        return new self('We can\'t send text messages at the moment. Please use your email instead.', 'sms_unavailable');
    }
}
