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

    // website tracking tag (gtag.js in layouts/app)
    'google_analytics' => env('GA_MEASUREMENT_ID', 'G-5GP3V1DHG8'),

    // Reporting APIs: GA4 Data API and Search Console (App\Support\Google; php artisan google:test).
    // All values are per server and per website, so none has a default.
    'google' => [
        'credentials' => env('GOOGLE_APPLICATION_CREDENTIALS'),
        'ga4_property_id' => env('GA4_PROPERTY_ID'),
        'gsc_site_url' => env('GSC_SITE_URL'),
        // not a secret: the key file must belong to this account, or it is refused
        'service_account' => env('GOOGLE_SERVICE_ACCOUNT_EMAIL', 'storagekeys-analytics@astral-trees-424608-a0.iam.gserviceaccount.com'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],


    // Cloudflare Turnstile on the website forms; off until both are set (App\Support\Captcha)
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    // bearer token for /api/mcp; only its hash is stored (php artisan mcp:token)
    'mcp' => [
        'token' => env('MCP_TOKEN'),
    ],

];
