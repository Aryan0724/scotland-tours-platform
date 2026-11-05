<?php

declare(strict_types=1);

namespace App\Domain\Auth\Enums;

enum VerificationPurpose: string
{
    case Verify = 'verify';   // confirm an email address or phone number
    case Reset = 'reset';     // reset a forgotten password
}
