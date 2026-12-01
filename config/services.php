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

    'google' => [
        'client_id' => '',
        'client_secret' => '',
        'redirect' => '',
    ],

    'sms_otp_driver' => env('SMS_OTP_DRIVER', 'twofactor'),

    'twofactor' => [
        'api_key' => env('TWOFACTOR_API_KEY'),
        'template' => env('TWOFACTOR_OTP_TEMPLATE'),
        'base_url' => env('TWOFACTOR_BASE_URL', 'https://2factor.in/API/V1'),
        'international' => env('TWOFACTOR_INTERNATIONAL', false),
    ],

    'messagecentral' => [
        'customer_id' => env('MESSAGECENTRAL_CUSTOMER_ID'),
        'auth_token' => env('MESSAGECENTRAL_AUTH_TOKEN'),
        'base64_key' => env('MESSAGECENTRAL_BASE64_KEY'),
        'base_url' => env('MESSAGECENTRAL_BASE_URL', 'https://cpaas.messagecentral.com'),
        'otp_length' => env('MESSAGECENTRAL_OTP_LENGTH', 6),
        'international' => env('MESSAGECENTRAL_INTERNATIONAL', true),
    ],
];
