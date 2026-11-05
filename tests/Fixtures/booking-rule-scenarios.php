<?php

declare(strict_types=1);

/*
 * Booking, dispatch and commission rule scenarios, shared by Pest and tools/verify-domain.php.
 */

use App\Domain\Booking\Enums\BookingStatus as S;
use App\Domain\Booking\Rules\BookingReference;
use App\Domain\Booking\Rules\CancellationPolicy;
use App\Domain\Booking\Rules\DispatchCheck;
use App\Domain\Partner\Rules\CommissionCalculator;

$t = static fn (string $when): DateTimeImmutable => new DateTimeImmutable($when);

$goodDriver = ['status' => 'active', 'document_expiries' => ['Private hire driver licence' => '2028-01-01', 'DVLA driving licence' => '2030-01-01']];
$goodVehicle = ['status' => 'active', 'passengers' => 3, 'luggage' => 2, 'document_expiries' => ['Private hire vehicle licence' => '2028-01-01', 'Insurance' => '2028-01-01', 'MOT certificate' => '2028-01-01']];

return [
    'online booking follows the normal status flow' => function (): array {
        $flow = [S::Confirmed, S::Assigned, S::Accepted, S::OnTheWay, S::Arrived, S::InProgress, S::Completed];
        $ok = true;
        for ($i = 0; $i < count($flow) - 1; $i++) {
            $ok = $ok && $flow[$i]->canTransitionTo($flow[$i + 1]);
        }

        return [[$ok, true]];
    },

    'illegal jumps are refused' => fn (): array => [
        [S::Confirmed->canTransitionTo(S::Completed), false],
        [S::Completed->canTransitionTo(S::Cancelled), false],
        [S::Refunded->allowedNext(), []],
        [S::InProgress->canTransitionTo(S::Cancelled), false],
    ],

    'unassigning a driver returns the booking to Confirmed' => fn (): array => [
        [S::Assigned->canTransitionTo(S::Confirmed), true],
        [S::Accepted->canTransitionTo(S::Confirmed), true],
    ],

    'driver app may only make driver moves' => fn (): array => [
        [S::Assigned->driverMayMoveTo(S::Accepted), true],
        [S::Assigned->driverMayMoveTo(S::Confirmed), true],
        [S::Accepted->driverMayMoveTo(S::Cancelled), false],
        [S::Confirmed->driverMayMoveTo(S::Assigned), false],
        [S::InProgress->driverMayMoveTo(S::Completed), true],
    ],

    'cancellation: free up to 24 hours before pickup' => function () use ($t): array {
        $policy = CancellationPolicy::freeUpTo24Hours();

        return [
            [$policy->evaluate(14500, $t('2026-11-21 14:30'), $t('2026-11-20 14:30'))->refundPence, 14500],
            [$policy->evaluate(14500, $t('2026-11-21 14:30'), $t('2026-11-20 14:31'))->refundPence, 0],
        ];
    },

    'cancellation: tiered rules pick the best rule the notice qualifies for' => function () use ($t): array {
        $policy = new CancellationPolicy([['hours_before' => 2, 'refund_bps' => 5000], ['hours_before' => 24, 'refund_bps' => 10000]]);
        $out = $policy->evaluate(10001, $t('2026-11-21 14:30'), $t('2026-11-21 10:00'));

        return [[$out->refundPence, 5001], [$out->matchedHoursBefore, 2], [$out->summary(), 'Cancelled at least 2 hours before pick-up: 50% refund.']];
    },

    'dispatch: a valid driver and vehicle can take the job' => function () use ($t, $goodDriver, $goodVehicle): array {
        $r = (new DispatchCheck())->evaluate($t('2026-11-21 14:30'), 70, 2, 2, $goodDriver, $goodVehicle, []);

        return [[$r->canAssign(), true], [$r->warnings, []]];
    },

    'dispatch: expired licence blocks the assignment' => function () use ($t, $goodDriver, $goodVehicle): array {
        $driver = $goodDriver;
        $driver['document_expiries']['Private hire driver licence'] = '2026-11-01';
        $r = (new DispatchCheck())->evaluate($t('2026-11-21 14:30'), 70, 2, 2, $driver, $goodVehicle, []);

        return [[$r->canAssign(), false], [$r->blocking, ["The driver's Private hire driver licence expired on 2026-11-01."]]];
    },

    'dispatch: document expiring within 30 days is a warning' => function () use ($t, $goodDriver, $goodVehicle): array {
        $vehicle = $goodVehicle;
        $vehicle['document_expiries']['MOT certificate'] = '2026-12-05';
        $r = (new DispatchCheck())->evaluate($t('2026-11-21 14:30'), 70, 2, 2, $goodDriver, $vehicle, []);

        return [[$r->canAssign(), true], [$r->warnings, ["The vehicle's MOT certificate expires on 2026-12-05."]]];
    },

    'dispatch: overlapping job (with 30 minute buffer) is a clash' => function () use ($t, $goodDriver, $goodVehicle): array {
        $check = new DispatchCheck(30);
        $jobs = [['reference' => 'ST-26-AAAAA', 'starts_at' => $t('2026-11-21 13:00'), 'minutes' => 70]];

        return [
            // other job ends 14:10, buffer to 14:40 > 14:30 => clash
            [$check->evaluate($t('2026-11-21 14:30'), 60, 2, 2, $goodDriver, $goodVehicle, $jobs)->clashingReferences, ['ST-26-AAAAA']],
            [$check->evaluate($t('2026-11-21 14:45'), 60, 2, 2, $goodDriver, $goodVehicle, $jobs)->canAssign(), true],
        ];
    },

    'dispatch: too many passengers for the vehicle is blocking, extra luggage is a warning' => function () use ($t, $goodDriver, $goodVehicle): array {
        $r = (new DispatchCheck())->evaluate($t('2026-11-21 14:30'), 60, 4, 3, $goodDriver, $goodVehicle, []);

        return [[$r->canAssign(), false], [count($r->warnings), 1]];
    },

    'commission: most specific rule wins' => function (): array {
        $calc = new CommissionCalculator();
        $rules = [
            ['route_id' => null, 'service_type' => null, 'kind' => 'percent', 'value' => 800],
            ['route_id' => 100, 'service_type' => null, 'kind' => 'fixed', 'value' => 1000],
            ['route_id' => null, 'service_type' => 'tour', 'kind' => 'percent', 'value' => 1200],
        ];

        return [
            [$calc->calculate($rules, 14500, null, 'transfer')->amountPence, 1160],
            [$calc->calculate($rules, 14500, 100, 'transfer')->amountPence, 1000],
            [$calc->calculate($rules, 49500, null, 'tour')->amountPence, 5940],
            [$calc->calculate([], 49500, null, 'tour'), null],
        ];
    },

    'booking references are readable and valid' => function (): array {
        $ref = BookingReference::generate('ST', new DateTimeImmutable('2026-11-05'));

        return [[BookingReference::isValid($ref), true], [str_starts_with($ref, 'ST-26-'), true], [BookingReference::isValid('ST-26-0OIL1'), false]];
    },
];
