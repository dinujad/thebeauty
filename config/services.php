<?php

// Optional git-ignored key file, used when the KOKO_* values are not in .env.
$kokoKeys = is_file(__DIR__.'/koko_keys.php') ? require __DIR__.'/koko_keys.php' : [];

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'koko' => [
        'base_url' => env('KOKO_BASE_URL', 'https://prodapi.paykoko.com'),
        'merchant_id' => env('KOKO_MERCHANT_ID') ?: ($kokoKeys['merchant_id'] ?? null),
        'api_key' => env('KOKO_API_KEY') ?: ($kokoKeys['api_key'] ?? null),
        'private_key' => env('KOKO_PRIVATE_KEY') ?: ($kokoKeys['private_key'] ?? null),
        'public_key' => env('KOKO_PUBLIC_KEY') ?: ($kokoKeys['public_key'] ?? null),
        // Koko links the keys to a plugin name; these keys were issued for "woocommerce".
        'plugin_name' => env('KOKO_PLUGIN_NAME', 'woocommerce'),
        'plugin_version' => env('KOKO_PLUGIN_VERSION', '1.0.1'),
        'installments' => 3,
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
