<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    'realtime' => [
        'socket_url' => env('SOCKET_URL', 'http://127.0.0.1:3001'),
        'internal_secret' => env('SOCKET_INTERNAL_SECRET', 'laundryku-local-socket-secret-2026'),
    ],

    'rust_engine' => [
        'url' => env('RUST_ENGINE_URL', 'http://127.0.0.1:8085'),
        'enabled' => (bool) env('RUST_ENGINE_ENABLED', true),
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'api_url' => env('WHATSAPP_API_URL', 'https://api.fonnte.com/send'),
        'api_token' => env('WHATSAPP_API_TOKEN'),
    ],

    'security' => [
        'login_max_attempts' => max(3, (int) env('LOGIN_MAX_ATTEMPTS', 5)),
        'otp_expiry_minutes' => max(1, (int) env('OTP_EXPIRY_MINUTES', 5)),
        'otp_max_attempts' => max(3, (int) env('OTP_MAX_ATTEMPTS', 5)),
    ],

];
