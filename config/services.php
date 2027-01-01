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

    // Passerelle SMS pour les codes OTP. Drivers : « log » (journal), « screen » (journal + code
    // affiché à l'écran, serveur de test uniquement), « beem » (Beem Africa) et « kya » (KYA SMS, secours).
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        // Vide = tous les pays. Pour restreindre (coût, abus) : indicatifs séparés par des virgules, ex. 229,225,33.
        'countries' => array_filter(array_map('trim', explode(',', (string) env('SMS_COUNTRIES')))),
        // Compte « Multicountry SMS » de Beem : identifiant et mot de passe remis par Beem,
        // différents de la clé API du tableau de bord.
        'beem' => [
            'username' => env('BEEM_SMS_USERNAME'),
            'password' => env('BEEM_SMS_PASSWORD'),
            'sender' => env('BEEM_SMS_SENDER') ?: 'LoyerPro', // 11 caractères maximum
            'base_url' => env('BEEM_SMS_BASE_URL') ?: 'https://api.blsmsgw.com:8443/bin',
        ],
        'kya' => [
            'api_key' => env('KYA_SMS_API_KEY'),
            'sender' => env('KYA_SMS_SENDER') ?: 'LoyerPro', // 11 caractères maximum
            'base_url' => env('KYA_SMS_BASE_URL') ?: 'https://route.kyasms.com/api/v3',
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
