<?php

declare(strict_types=1);

/**
 * Application configuration.
 * Switch driver/cache/counter implementations here.
 */
return [
    // 'elasticsearch' | 'mysql'
    'driver' => 'elasticsearch',

    // 'file' — later e.g. 'redis'
    'cache' => [
        'type' => 'file',
        'directory' => dirname(__DIR__) . '/var/cache',
    ],

    // 'file' — later e.g. 'database'
    'counter' => [
        'type' => 'file',
        'path' => dirname(__DIR__) . '/var/counter/counters.txt',
    ],
];
