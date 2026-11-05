<?php

declare(strict_types=1);

/*
 * Runs the shared pricing scenarios (tests/Fixtures/pricing-scenarios.php). The same file
 * is run by tools/verify-domain.php, so the engine can be checked without Composer.
 */

$scenarios = require __DIR__.'/../../Fixtures/pricing-scenarios.php';

foreach ($scenarios as $name => $scenario) {
    it($name, function () use ($scenario): void {
        foreach ($scenario() as $i => [$actual, $expected]) {
            expect($actual)->toEqual($expected, "check #{$i}");
        }
    });
}
