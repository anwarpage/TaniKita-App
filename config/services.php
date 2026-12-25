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

    'ml' => [
        'enabled' => filter_var(env('ML_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOL),
        'url' => rtrim((string) env('ML_SERVICE_URL', 'http://127.0.0.1:8001'), '/'),
        'token' => (string) env('ML_SERVICE_TOKEN', ''),
        'timeout' => (float) env('ML_SERVICE_TIMEOUT', 1.5),
    ],

    'google_maps' => [
        'api_key' => (string) env('GOOGLE_MAPS_API_KEY', ''),
        'map_id' => (string) env('GOOGLE_MAPS_MAP_ID', ''),
    ],

    'geo' => [
        'ca_bundle' => (string) env('GEO_CA_BUNDLE', ''),
    ],

];
