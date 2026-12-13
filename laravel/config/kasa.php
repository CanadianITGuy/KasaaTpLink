<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Kasa account
    |--------------------------------------------------------------------------
    |
    | Credentials should be provided through the environment, never committed.
    |
    */
    'email' => env('KASA_EMAIL'),
    'password' => env('KASA_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Cloud endpoint
    |--------------------------------------------------------------------------
    |
    | Supported regions: us, eu, apac, global.
    | Set 'url' to override the region mapping entirely (useful for testing or
    | if TP-Link changes an endpoint).
    |
    */
    'region' => env('KASA_REGION', 'us'),
    'url' => env('KASA_URL'),

    /*
    |--------------------------------------------------------------------------
    | Default device
    |--------------------------------------------------------------------------
    |
    | Optional. When empty, listDevices() is used and turnOn()/turnOff()
    | require an explicit device id.
    |
    */
    'device_id' => env('KASA_DEVICE_ID'),

    'app_type' => env('KASA_APP_TYPE', 'Kasa_Android'),
    'timeout' => (int) env('KASA_TIMEOUT', 15),

    /*
    | Keep SSL verification enabled in production. Disable only as a temporary
    | workaround for broken local CA bundles.
    */
    'verify_ssl' => env('KASA_VERIFY_SSL', true),
];
