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

    'billplz' => [
        'api_key' => env('BILLPLZ_API_KEY'),
        'collection_id' => env('BILLPLZ_COLLECTION_ID'),
        'signature_key' => env('BILLPLZ_SIGNATURE_KEY'),
        'base_url' => env('BILLPLZ_BASE_URL', 'https://www.billplz-sandbox.com'),
    ],

    'maps' => [
        'embed_key' => env('GOOGLE_MAPS_EMBED_KEY'),
    ],

    'gmail' => ['client_id'=>env('GOOGLE_MAIL_CLIENT_ID'), 'client_secret'=>env('GOOGLE_MAIL_CLIENT_SECRET'), 'redirect'=>env('GOOGLE_MAIL_REDIRECT_URI'), 'from'=>env('GOOGLE_MAIL_FROM')],
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL', 'http://localhost') . '/auth/google/callback'),
    ],

    'clinic_scanner' => [
        'token' => env('CLINIC_SCANNER_TOKEN'),
    ],

    'iot_camera' => [
        'stream_url' => env('IOT_CAMERA_STREAM_URL', ''),
        'preview_url' => env('IOT_CAMERA_PREVIEW_URL', ''),
    ],

];
