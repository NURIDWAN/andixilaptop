<?php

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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'payment_driver' => env('PAYMENT_GATEWAY', 'midtrans'),

    'midtrans' => [
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        'api_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2',
    ],

    'qrisly' => [
        'api_key' => env('QRISLY_API_KEY'),
        'callback_key' => env('QRISLY_CALLBACK_KEY'),
        'qris_id' => env('QRISLY_QRIS_ID'),
        'is_production' => (bool) env('QRISLY_IS_PRODUCTION', false),
        'base_url' => rtrim((string) env(
            'QRISLY_BASE_URL',
            env('QRISLY_IS_PRODUCTION', false)
                ? 'https://api.collaborator.komerce.id/user'
                : 'https://api-sandbox.collaborator.komerce.id/user',
        ), '/'),
        'timeout' => 10,
    ],

    'rajaongkir' => [
        'api_key' => env('RAJAONGKIR_API_KEY'),
        'base_url' => rtrim((string) env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'), '/'),
        'timeout' => 10,
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'google_places' => [
        'api_key' => env('GOOGLE_PLACES_API_KEY'),
        'place_id' => env('GOOGLE_PLACES_PLACE_ID'),
        'cache_hours' => (int) env('GOOGLE_PLACES_CACHE_HOURS', 6),
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'tebar' => [
        'api_key' => env('TEBAR_API_KEY'),
        'base_url' => rtrim((string) env('TEBAR_BASE_URL', 'https://api.tebar.app/v1'), '/'),
        'profile_id' => env('TEBAR_PROFILE_ID'),
        'webhook_secret' => env('TEBAR_WEBHOOK_SECRET'),
        'timeout' => 20,
    ],

    'mcp' => [
        'articles_token' => env('MCP_ARTICLES_HTTP_TOKEN'),
        'articles_write_enabled' => env('MCP_ARTICLES_WRITE_ENABLED', 'false'),
        'articles_actor_id' => env('MCP_ARTICLES_ACTOR_ID'),
    ],

];
