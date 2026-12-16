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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'tiktok' => [
        'pixel_id'        => env('TIKTOK_PIXEL_ID'),
        'access_token'    => env('TIKTOK_ACCESS_TOKEN'),
        'test_event_code' => env('TIKTOK_TEST_EVENT_CODE'),
    ],

    'zalo' => [
        'app_id'           => env('ZALO_APP_ID'),
        'app_secret'       => env('ZALO_APP_SECRET'),
        'oa_refresh_token' => env('ZALO_OA_REFRESH_TOKEN'),
        'redirect'         => env('ZALO_REDIRECT_URI'),
    ],

    'gemini' => [
        'api_key'         => env('GEMINI_API_KEY'),
        'translate_model' => env('GEMINI_TRANSLATE_MODEL', 'gemini-2.5-flash'),
    ],

    'media' => [
        'cron_enabled'       => filter_var(env('MEDIA_CRON_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'shard_cron_enabled' => filter_var(env('MEDIA_SHARD_CRON_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'max_files'          => (int) env('MEDIA_MAX_FILES_PER_FOLDER', 500),
        'max_kb'             => (int) env('MEDIA_MAX_KB', 200),
    ],
];
