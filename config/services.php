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

    'infobip' => [
        'base_url' => env('INFOBIP_BASE_URL'),
        'api_key'  => env('INFOBIP_API_KEY'),
    ],

    'whatchimp' => [
        'base_url'        => env('WHATCHIMP_BASE_URL', 'https://app.whatchimp.com'),
        'api_key' => env('WHATCHIMP_API_KEY'),
        'phone_number_id' => env('WHATSAPP_NUMBER_ID'),
        'ca_bundle'       => env('WHATCHIMP_CA_BUNDLE'),
        'link_prefix' => env('WHATSAPP_LINK_PREFIX', ''),
    ],
    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
    ],
    'browsershot' => [
        'node_binary' => env('NODE_BINARY_PATH'),
        'npm_binary' => env('NPM_BINARY_PATH'),
    ],
    'google' => [
        'maps_key' => env('GOOGLE_MAPS_KEY'),
    ],
    'makani' => [
        'url' => env('MAKANI_API_URL', 'https://www.makani.ae/MakaniPublicDataService/MakaniPublic.svc'),
    ],

];
