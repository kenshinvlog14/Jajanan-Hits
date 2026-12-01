<?php

$rawMidtransServerKey = (string) env('MIDTRANS_SERVER_KEY', '');
$cleanMidtransServerKey = preg_replace('/\s+/', '', trim($rawMidtransServerKey, " \t\n\r\0\x0B\"'"));
$cleanMidtransServerKey = preg_replace(
    '/^(SB-Mid-server|Mid-server)[\s:-]+(SB-Mid-server-|Mid-server-)/i',
    '$2',
    $cleanMidtransServerKey
);

$rawMidtransClientKey = (string) env('MIDTRANS_CLIENT_KEY', '');
$cleanMidtransClientKey = preg_replace('/\s+/', '', trim($rawMidtransClientKey, " \t\n\r\0\x0B\"'"));
$cleanMidtransClientKey = preg_replace(
    '/^(SB-Mid-client|Mid-client)[\s:-]+(SB-Mid-client-|Mid-client-)/i',
    '$2',
    $cleanMidtransClientKey
);

if (str_starts_with($cleanMidtransServerKey, 'SB-Mid-server-') || str_starts_with($cleanMidtransClientKey, 'SB-Mid-client-')) {
    $midtransIsProduction = false;
} elseif (str_starts_with($cleanMidtransServerKey, 'Mid-server-') || str_starts_with($cleanMidtransClientKey, 'Mid-client-')) {
    $midtransIsProduction = true;
} else {
    $midtransIsProduction = filter_var(
        env('MIDTRANS_IS_PRODUCTION', true),
        FILTER_VALIDATE_BOOLEAN
    );
}

$defaultSnapUrl = $midtransIsProduction
    ? 'https://app.midtrans.com/snap/v1/transactions'
    : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

$defaultSnapJsUrl = $midtransIsProduction
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js';

$defaultCoreUrl = $midtransIsProduction
    ? 'https://api.midtrans.com/v2'
    : 'https://api.sandbox.midtrans.com/v2';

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
        'is_production' => $midtransIsProduction,
        'merchant_id'   => trim((string) env('MIDTRANS_MERCHANT_ID', ''), " \t\n\r\0\x0B\"'"),
        'client_key'    => $cleanMidtransClientKey,
        'server_key'    => $cleanMidtransServerKey,
        'snap_url'      => env('MIDTRANS_SNAP_URL') ?: $defaultSnapUrl,
        'snap_js_url'   => env('MIDTRANS_SNAP_JS_URL') ?: $defaultSnapJsUrl,
        'core_url'      => env('MIDTRANS_CORE_URL') ?: $defaultCoreUrl,
    ],

];