<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payment Driver
    |--------------------------------------------------------------------------
    | Supported: "simulation", "midtrans"
    */
    'driver' => env('PAYMENT_DRIVER', 'simulation'),

    /*
    |--------------------------------------------------------------------------
    | Payment Expiration (in minutes)
    |--------------------------------------------------------------------------
    */
    'expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Configuration (Ready for Production / Sandbox Integration)
    |--------------------------------------------------------------------------
    */
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'is_sanitized' => true,
        'is_3ds' => true,
    ],
];
