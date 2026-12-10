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

    'fonte' => [
        'enabled' => env('FONTE_ENABLED', false),
        'base_url' => env('FONTE_BASE_URL', 'https://api.fonnte.com'),
        'token' => env('FONTE_API_TOKEN'),
        'admin_phone' => env('FONTE_ADMIN_PHONE'),
    ],

    'google_analytics' => [
        'enabled' => filter_var(env('GOOGLE_ANALYTICS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'measurement_id' => env('GOOGLE_ANALYTICS_ID'),
        'debug_mode' => filter_var(env('GOOGLE_ANALYTICS_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
        'track_local' => filter_var(env('GOOGLE_ANALYTICS_TRACK_LOCAL', false), FILTER_VALIDATE_BOOLEAN),
    ],

];
