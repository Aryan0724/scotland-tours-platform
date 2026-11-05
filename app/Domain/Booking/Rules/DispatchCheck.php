<?php

declare(strict_types=1);

namespace App\Domain\Booking\Rules;

use DateTimeImmutable;

/**
 * Checks whether a driver and vehicle can take a job (admin guide: dispatch screen and
 * document expiry). Pure logic: callers pass in plain facts loaded from the database.
 *
 * Blocking problems stop the assignment. Warnings are shown to the dispatcher.
 */
final readonly class DispatchCheck
{
    public function __construct(
        private int $bufferMinutes = 30,
    ) {
    }

    /**
     * @param  array{status: string, document_expiries: array<string, ?string>}  $driver  expiries as Y-m-d keyed by document label
     * @param  array{status: string, passengers: int, luggage: int, document_expiries: array<string, ?string>}|null  $vehicle
     * @param  list<array{reference: string, starts_at: DateTimeImmutable, minutes: int}>  $driverJobs  the driver's other active jobs
     * @param  list<string>  $requiredDriverDocuments
     * @param  list<string>  $requiredVehicleDocuments
     */
    public function evaluate(
        DateTimeImmutable $jobStart,
        int $jobMinutes,
        int $passengers,
        int $luggage,
        array $driver,
        ?array $vehicle,
        array $driverJobs,
        array $requiredDriverDocuments = ['Private hire driver licence', 'DVLA driving licence'],
        array $requiredVehicleDocuments = ['Private hire vehicle licence', 'Insurance', 'MOT certificate'],
        bool $withinShift = true,
    ): DispatchResult {
        $blocking = [];
        $warnings = [];
        $jobDate = $jobStart->format('Y-m-d');

        if ($driver['status'] !== 'active') {
            $blocking[] = "The driver is {$driver['status']}.";
        }

        foreach ($requiredDriverDocuments as $doc) {
            $expiry = $driver['document_expiries'][$doc] ?? null;
            if ($expiry === null) {
                $blocking[] = "The driver has no {$doc} on file.";
            } elseif ($expiry < $jobDate) {
                $blocking[] = "The driver's {$doc} expired on {$expiry}.";
            } elseif ($expiry <= $jobStart->modify('+30 days')->format('Y-m-d')) {
                $warnings[] = "The driver's {$doc} expires on {$expiry}.";
            }
        }

        if ($vehicle === null) {
            $blocking[] = 'No vehicle is linked to this driver.';
        } else {
            if ($vehicle['status'] !== 'active') {
                $blocking[] = 'The vehicle is '.str_replace('_', ' ', $vehicle['status']).'.';
            }

            if ($passengers > $vehicle['passengers']) {
                $blocking[] = "The vehicle seats {$vehicle['passengers']}, but the booking has {$passengers} passengers.";
            }

            if ($luggage > $vehicle['luggage']) {
                $warnings[] = "The vehicle takes {$vehicle['luggage']} large cases, but the booking has {$luggage}.";
            }

            foreach ($requiredVehicleDocuments as $doc) {
                $expiry = $vehicle['document_expiries'][$doc] ?? null;
                if ($expiry === null) {
                    $blocking[] = "The vehicle has no {$doc} on file.";
                } elseif ($expiry < $jobDate) {
                    $blocking[] = "The vehicle's {$doc} expired on {$expiry}.";
                } elseif ($expiry <= $jobStart->modify('+30 days')->format('Y-m-d')) {
                    $warnings[] = "The vehicle's {$doc} expires on {$expiry}.";
                }
            }
        }

        $jobEnd = $jobStart->modify('+'.($jobMinutes + $this->bufferMinutes).' minutes');
        $jobStartBuffered = $jobStart->modify('-'.$this->bufferMinutes.' minutes');
        $clashes = [];

        foreach ($driverJobs as $other) {
            $otherEnd = $other['starts_at']->modify('+'.$other['minutes'].' minutes');
            if ($other['starts_at'] < $jobEnd && $otherEnd > $jobStartBuffered) {
                $clashes[] = $other['reference'];
            }
        }

        if ($clashes !== []) {
            $blocking[] = 'The driver already has a job at that time: '.implode(', ', $clashes).'.';
        }

        if (! $withinShift) {
            $warnings[] = 'The pick-up is outside the driver\'s usual shift.';
        }

        return new DispatchResult($blocking, $warnings, $clashes);
    }
}
