<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    'testing_guard' => [
        'driver' => 'mariadb',
        'allowed_hosts' => ['127.0.0.1', 'localhost'],
        'port' => 3306,
        'database' => 'eduflow_test',
    ],

    'teacher_cv' => [
        'disk' => env('EDUFLOW_PRIVATE_DISK', 'private'),
        'max_kb' => 5120,
        'allowed_mimes' => ['application/pdf'],
    ],

    'activation_codes' => [
        'active_pepper_version' => (int) env('ACTIVATION_CODE_PEPPER_VERSION', 1),
        'peppers' => array_filter([
            1 => env('ACTIVATION_CODE_PEPPER_V1'),
            2 => env('ACTIVATION_CODE_PEPPER_V2'),
            3 => env('ACTIVATION_CODE_PEPPER_V3'),
        ], static fn (?string $value): bool => is_string($value) && $value !== ''),
    ],

    /*
     * Unresolved external integrations remain strictly disabled / interface-backed
     * until commercial policies and credentials are approved.
     */
    'integrations' => [
        'payment_gateway' => env('EDUFLOW_PAYMENT_GATEWAY', 'unconfigured'),
        'video_provider' => env('EDUFLOW_VIDEO_PROVIDER', 'mock'),
        'ai_provider' => env('EDUFLOW_AI_PROVIDER', 'unconfigured'),
    ],
];
