<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'payment' => [
        'default' => env('DEFAULT_PAYMENT_GATEWAY', 'midtrans'),
    ],

    'midtrans' => [
        'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', true), FILTER_VALIDATE_BOOLEAN),
        'merchant_id'   => env('MIDTRANS_MERCHANT_ID'),
        'client_key'    => str_replace('Mid-client Mid-client-', 'Mid-client-', (string) env('MIDTRANS_CLIENT_KEY', '')),
        'server_key'    => env('MIDTRANS_SERVER_KEY'),
        'snap_url'      => env('MIDTRANS_SNAP_URL', 'https://app.midtrans.com/snap/v1/transactions'),
        'snap_js_url'   => env('MIDTRANS_SNAP_JS_URL', 'https://app.midtrans.com/snap/snap.js'),
        'core_url'      => env('MIDTRANS_CORE_URL', 'https://api.midtrans.com/v2'),
    ],

];