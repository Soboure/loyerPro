<?php

return [
    /*
    | Passerelles de paiement des PROPRIÉTAIRES (lien de paiement connecté).
    | PAYMENTS_FAKE=true : toutes les passerelles sont simulées (développement local),
    | aucune clé FedaPay / KKiaPay n'est nécessaire.
    */
    'fake' => (bool) env('PAYMENTS_FAKE', env('APP_ENV') === 'local'),

    'fedapay' => [
        'live_url' => 'https://api.fedapay.com/v1',
        'sandbox_url' => 'https://sandbox-api.fedapay.com/v1',
    ],

    'kkiapay' => [
        'live_url' => 'https://api.kkiapay.me',
        'sandbox_url' => 'https://api-sandbox.kkiapay.me',
    ],

    'saspay' => [
        'live_url' => 'https://api.saspay.me/api/v1',
        'sandbox_url' => 'https://sandbox-api.saspay.me/api/v1',
    ],

    /*
    | Compte marchand de LoyerPro pour encaisser les ABONNEMENTS (pas les loyers).
    | provider : saspay, fedapay ou kkiapay.
    */
    'platform' => [
        'provider' => env('PLATFORM_PAYMENT_PROVIDER', 'fedapay'),
        'api_key' => env('PLATFORM_PAYMENT_SECRET_KEY'),
        'public_key' => env('PLATFORM_PAYMENT_PUBLIC_KEY'),
        'webhook_secret' => env('PLATFORM_PAYMENT_WEBHOOK_SECRET'),
        'sandbox' => (bool) env('PLATFORM_PAYMENT_SANDBOX', true),
    ],

    // Disque des quittances PDF. Vide = disque par défaut (local en dev, bucket sur Laravel Cloud).
    'receipts_disk' => env('RECEIPTS_DISK') ?: null,
];
