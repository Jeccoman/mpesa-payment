<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default account
    |--------------------------------------------------------------------------
    |
    | The account used when you call Mpesa::stk(), Mpesa::b2c(), etc. without
    | selecting one explicitly via Mpesa::account('name').
    |
    */

    'default' => env('MPESA_ACCOUNT', 'kenya'),

    /*
    |--------------------------------------------------------------------------
    | Accounts
    |--------------------------------------------------------------------------
    |
    | Configure as many accounts as you need. Two drivers are available:
    |
    |  - "daraja"  : Safaricom Daraja API (Kenya).
    |  - "openapi" : Vodacom M-Pesa OpenAPI (Tanzania, DRC, Lesotho).
    |
    | Callback URLs left empty are filled in automatically from the package
    | routes when "routes.auto_callbacks" is enabled.
    |
    */

    'accounts' => [

        'kenya' => [
            'driver' => 'daraja',
            'environment' => env('MPESA_ENVIRONMENT', 'sandbox'),
            'consumer_key' => env('MPESA_CONSUMER_KEY'),
            'consumer_secret' => env('MPESA_CONSUMER_SECRET'),

            // Paybill / head office shortcode and Lipa na M-Pesa Online passkey.
            'shortcode' => env('MPESA_SHORTCODE', '174379'),
            'passkey' => env('MPESA_PASSKEY'),

            // Till number used as PartyB for Buy Goods STK pushes and QR codes.
            'till_number' => env('MPESA_TILL_NUMBER'),

            // Initiator used by B2C, B2B, balance, status, reversal and tax APIs.
            // Provide either a ready-made security_credential, or the initiator
            // password plus the path to the Safaricom public certificate.
            'initiator_name' => env('MPESA_INITIATOR_NAME'),
            'initiator_password' => env('MPESA_INITIATOR_PASSWORD'),
            'security_credential' => env('MPESA_SECURITY_CREDENTIAL'),
            'certificate_path' => env('MPESA_CERTIFICATE_PATH'),

            'callbacks' => [
                'stk' => env('MPESA_STK_CALLBACK_URL'),
                'confirmation' => env('MPESA_C2B_CONFIRMATION_URL'),
                'validation' => env('MPESA_C2B_VALIDATION_URL'),
                'result' => env('MPESA_RESULT_URL'),
                'timeout' => env('MPESA_TIMEOUT_URL'),
                'b2b_checkout' => env('MPESA_B2B_CHECKOUT_CALLBACK_URL'),
                'ratiba' => env('MPESA_RATIBA_CALLBACK_URL'),
                // Optional per-API overrides, e.g. 'b2c_result', 'b2c_timeout',
                // 'b2b_result', 'balance_result', 'status_result',
                // 'reversal_result', 'tax_result' (and their *_timeout keys).
            ],
        ],

        'tanzania' => [
            'driver' => 'openapi',
            'environment' => env('MPESA_TZ_ENVIRONMENT', 'sandbox'),
            'market' => 'vodacomTZN',
            'api_key' => env('MPESA_TZ_API_KEY'),
            'public_key' => env('MPESA_TZ_PUBLIC_KEY'),
            'service_provider_code' => env('MPESA_TZ_SERVICE_PROVIDER_CODE'),
            'session_ttl' => 3000,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP
    |--------------------------------------------------------------------------
    |
    | Payment requests are only retried when the connection could not be
    | established, so a payment is never submitted twice.
    |
    */

    'http' => [
        'timeout' => (float) env('MPESA_HTTP_TIMEOUT', 30),
        'connect_timeout' => (float) env('MPESA_HTTP_CONNECT_TIMEOUT', 10),
        'retries' => (int) env('MPESA_HTTP_RETRIES', 2),
        'retry_delay_ms' => 250,
        'verify' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache & logging
    |--------------------------------------------------------------------------
    |
    | Access tokens and OpenAPI sessions are cached in this store. Set the log
    | channel to null to disable request logging (sensitive fields are always
    | redacted).
    |
    */

    'cache' => [
        'store' => env('MPESA_CACHE_STORE'),
        'prefix' => 'mpesa',
    ],

    'log_channel' => env('MPESA_LOG_CHANNEL'),

    /*
    |--------------------------------------------------------------------------
    | Callback routes
    |--------------------------------------------------------------------------
    |
    | The package registers POST endpoints that parse M-Pesa callbacks and
    | dispatch Laravel events:
    |
    |   {prefix}/stk                  StkCallbackReceived
    |   {prefix}/c2b/validation       C2BValidationReceived
    |   {prefix}/c2b/confirmation     C2BConfirmationReceived
    |   {prefix}/result/{type?}       ResultReceived
    |   {prefix}/timeout/{type?}      TimeoutReceived
    |   {prefix}/b2b-checkout         B2BCheckoutCallbackReceived
    |   {prefix}/ratiba               StandingOrderCallbackReceived
    |
    */

    'routes' => [
        'enabled' => env('MPESA_ROUTES_ENABLED', true),
        'prefix' => env('MPESA_ROUTES_PREFIX', 'payments/callbacks'),
        // Public HTTPS base used for generated callback URLs (defaults to APP_URL).
        'base_url' => env('MPESA_CALLBACK_BASE_URL'),
        'middleware' => ['api'],
        'auto_callbacks' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Callback security
    |--------------------------------------------------------------------------
    |
    | "token": when set, callback URLs generated by the package carry a
    | ?token=... parameter and requests without it are rejected.
    |
    | "allowed_ips": when "verify_ip" is enabled, only these addresses may
    | reach the callback routes. The defaults are Safaricom's published
    | callback addresses; confirm them with Safaricom for your integration.
    |
    */

    'security' => [
        'token' => env('MPESA_CALLBACK_TOKEN'),
        'verify_ip' => env('MPESA_VERIFY_CALLBACK_IP', false),
        'allowed_ips' => [
            '196.201.214.200',
            '196.201.214.206',
            '196.201.213.114',
            '196.201.214.207',
            '196.201.214.208',
            '196.201.213.44',
            '196.201.212.127',
            '196.201.212.138',
            '196.201.212.129',
            '196.201.212.136',
            '196.201.212.74',
            '196.201.212.69',
        ],
    ],

];
