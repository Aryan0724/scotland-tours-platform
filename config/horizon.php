<?php

declare(strict_types=1);

use Illuminate\Support\Str;

/*
| Queue workers for emails, SMS, PDFs and webhooks. Every environment the app runs in needs an
| entry under "environments", or Horizon starts with no workers and jobs pile up unprocessed.
*/
return [
    'domain' => env('HORIZON_DOMAIN'),
    'path' => env('HORIZON_PATH', 'horizon'),
    'use' => 'default',
    'prefix' => env('HORIZON_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_horizon:'),
    'middleware' => ['web'],

    'waits' => ['redis:default' => 60],

    'trim' => [
        'recent' => 60,
        'pending' => 60,
        'completed' => 60,
        'recent_failed' => 10080,
        'failed' => 10080,
        'monitored' => 10080,
    ],

    'silenced' => [],
    'metrics' => ['trim_snapshots' => ['job' => 24, 'queue' => 24]],
    'fast_termination' => false,
    'memory_limit' => 128,

    'defaults' => [
        'workers' => [
            'connection' => 'redis',
            'queue' => ['default'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 1,
            'maxTime' => 0,
            'maxJobs' => 0,
            'memory' => 128,
            'tries' => 3,
            'backoff' => [10, 60, 300],
            'timeout' => 90,
            'nice' => 0,
        ],
    ],

    'environments' => [
        'production' => [
            'workers' => ['maxProcesses' => 6, 'balanceMaxShift' => 1, 'balanceCooldown' => 3],
        ],
        'staging' => [
            'workers' => ['maxProcesses' => 2],
        ],
        'local' => [
            'workers' => ['maxProcesses' => 2],
        ],
    ],
];
