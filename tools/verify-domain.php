<?php

declare(strict_types=1);

/*
 * Framework-free check of the pure domain code (pricing engine, booking rules).
 * Runs without `composer install`: `php tools/verify-domain.php`.
 * The full Pest suite covers the same scenarios plus everything that needs Laravel.
 */

spl_autoload_register(static function (string $class): void {
    $map = [
        'App\\Domain\\' => __DIR__.'/../app/Domain/',
        'Tests\\Support\\' => __DIR__.'/../tests/Support/',
    ];

    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

// Stand-ins for the two Filament interfaces our enums implement, so this runs without vendor/.
foreach (['HasLabel', 'HasColor'] as $iface) {
    if (! interface_exists("Filament\\Support\\Contracts\\{$iface}")) {
        eval("namespace Filament\\Support\\Contracts; interface {$iface} {}");
    }
}

$suites = [
    'Pricing engine' => require __DIR__.'/../tests/Fixtures/pricing-scenarios.php',
    'Booking rules' => require __DIR__.'/../tests/Fixtures/booking-rule-scenarios.php',
];

$failed = 0;
$passed = 0;

foreach ($suites as $suite => $scenarios) {
    echo "\n{$suite}\n";
    foreach ($scenarios as $name => $scenario) {
        try {
            $checks = $scenario();
            $errors = [];
            foreach ($checks as $i => [$actual, $expected]) {
                if ($actual !== $expected) {
                    $errors[] = sprintf('check %d: expected %s, got %s', $i + 1, var_export($expected, true), var_export($actual, true));
                }
            }
        } catch (Throwable $e) {
            $errors = [get_class($e).': '.$e->getMessage().' at '.basename($e->getFile()).':'.$e->getLine()];
        }

        if ($errors === []) {
            $passed++;
            echo "  ok    {$name}\n";
        } else {
            $failed++;
            echo "  FAIL  {$name}\n        ".implode("\n        ", $errors)."\n";
        }
    }
}

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
