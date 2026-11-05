<?php

declare(strict_types=1);

namespace App\Domain\Booking\Rules;

final readonly class DispatchResult
{
    /**
     * @param  list<string>  $blocking
     * @param  list<string>  $warnings
     * @param  list<string>  $clashingReferences
     */
    public function __construct(
        public array $blocking,
        public array $warnings,
        public array $clashingReferences,
    ) {
    }

    public function canAssign(): bool
    {
        return $this->blocking === [];
    }
}
