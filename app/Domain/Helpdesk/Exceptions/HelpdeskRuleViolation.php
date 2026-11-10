<?php

declare(strict_types=1);

namespace App\Domain\Helpdesk\Exceptions;

use DomainException;

/** A chat or ticket action that the rules do not allow; the message is shown to the user. */
final class HelpdeskRuleViolation extends DomainException {}
