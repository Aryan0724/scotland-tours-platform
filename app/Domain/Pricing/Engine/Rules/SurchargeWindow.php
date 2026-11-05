<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine\Rules;

use DateTimeImmutable;

/**
 * When a surcharge applies. Every condition that is set must match:
 *  - time of day (may cross midnight, for example 23:00 to 06:00)
 *  - days of the week (1 = Monday ... 7 = Sunday)
 *  - a date range (for example Hogmanay, 30 December to 2 January)
 *  - specific dates (bank holidays, event days)
 *  - vehicle types
 */
final readonly class SurchargeWindow
{
    /**
     * @param  list<int>  $daysOfWeek
     * @param  list<string>  $dates  Y-m-d
     * @param  list<int>  $vehicleTypeIds
     */
    public function __construct(
        public SurchargeRule $rule,
        public ?string $startTime = null,
        public ?string $endTime = null,
        public array $daysOfWeek = [],
        public ?string $startDate = null,
        public ?string $endDate = null,
        public array $dates = [],
        public array $vehicleTypeIds = [],
        public bool $active = true,
    ) {
    }

    public function appliesAt(DateTimeImmutable $moment, int $vehicleTypeId): bool
    {
        if (! $this->active) {
            return false;
        }

        if ($this->vehicleTypeIds !== [] && ! in_array($vehicleTypeId, $this->vehicleTypeIds, true)) {
            return false;
        }

        $date = $moment->format('Y-m-d');

        if ($this->startDate !== null && $date < $this->startDate) {
            return false;
        }

        if ($this->endDate !== null && $date > $this->endDate) {
            return false;
        }

        if ($this->dates !== [] && ! in_array($date, $this->dates, true)) {
            return false;
        }

        if ($this->daysOfWeek !== [] && ! in_array((int) $moment->format('N'), $this->daysOfWeek, true)) {
            return false;
        }

        if ($this->startTime !== null && $this->endTime !== null) {
            $time = $moment->format('H:i');
            $start = substr($this->startTime, 0, 5);
            $end = substr($this->endTime, 0, 5);

            $inWindow = $start <= $end
                ? ($time >= $start && $time < $end)
                : ($time >= $start || $time < $end); // crosses midnight

            if (! $inWindow) {
                return false;
            }
        }

        return true;
    }
}
