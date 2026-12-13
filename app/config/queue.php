<?php

declare(strict_types=1);

/**
 * Queue configuration. The "background" pipeline is declared in .rr.yaml (jobs.pipelines).
 *
 * @link https://spiral.dev/docs/queue-configuration
 */
return [
    'default' => env('QUEUE_CONNECTION', 'roadrunner'),

    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],
        'roadrunner' => [
            'driver' => 'roadrunner',
            'pipeline' => 'background',
        ],
    ],

    'registry' => [
        'handlers' => [
            \App\Background\ProcessJob::NAME => \App\Background\ProcessJob::class,
        ],
    ],
];
