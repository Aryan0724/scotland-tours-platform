<?php

declare(strict_types=1);

namespace App\Domain\Auth\Enums;

enum VerificationChannel: string
{
    case Mail = 'mail';
    case Sms = 'sms';
}
