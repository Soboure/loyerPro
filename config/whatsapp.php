<?php

/*
 * WhatsApp Cloud API (Meta). En local, WHATSAPP_DRIVER=log écrit les messages dans
 * storage/logs/laravel.log au lieu de les envoyer.
 *
 * Chaque modèle (template) doit être créé et validé dans le WhatsApp Manager de Meta,
 * catégorie « utility », langue « fr », avec EXACTEMENT les mêmes variables {{1}}, {{2}}…
 * Le texte ci-dessous sert de référence pour la soumission et pour le driver « log ».
 */

return [
    'driver' => env('WHATSAPP_DRIVER', 'log'), // log | cloud

    'cloud' => [
        'api_version' => env('WHATSAPP_API_VERSION', 'v23.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'token' => env('WHATSAPP_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'), // vérifie X-Hub-Signature-256 des webhooks
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'), // vérification de l'URL du webhook par Meta
    ],

    'language' => 'fr',

    // Nombre maximal de tentatives (envoi + relances nocturnes).
    'max_attempts' => 3,

    'templates' => [
        'welcome' => [
            'name' => 'loyerpro_bienvenue',
            'body' => 'Bonjour {{1}}, votre propriétaire {{2}} utilise LoyerPro pour le loyer de {{3}}. Vous recevrez ici vos rappels et vos reçus. Payer : {{4}}. Répondez STOP pour ne plus recevoir de messages.',
        ],
        'reminder_j_minus_3' => [
            'name' => 'loyerpro_rappel_j_moins_3',
            'body' => 'Bonjour {{1}}, votre loyer de {{2}} ({{3}} F) est à payer le {{4}}. Payer ici : {{5}}',
        ],
        'reminder_j' => [
            'name' => 'loyerpro_rappel_j',
            'body' => "Bonjour {{1}}, c'est aujourd'hui le jour du loyer de {{2}} : {{3}} F. Payer ici : {{5}}",
        ],
        'reminder_j_plus_3' => [
            'name' => 'loyerpro_relance_j_plus_3',
            'body' => 'Bonjour {{1}}, le loyer de {{2}} ({{3}} F) prévu le {{4}} est en retard. Payer ici : {{5}}',
        ],
        'reminder_j_plus_7' => [
            'name' => 'loyerpro_relance_j_plus_7',
            'body' => 'Bonjour {{1}}, le loyer de {{2}} ({{3}} F) a une semaine de retard. Merci de payer vite : {{5}}',
        ],
        'receipt' => [
            'name' => 'loyerpro_quittance',
            'body' => 'Merci {{1}} ! Votre paiement de {{2}} F pour le loyer de {{3}} est bien arrivé. Votre reçu n° {{4}} est joint.',
            'document' => true,
        ],
        'payment_owner' => [
            'name' => 'loyerpro_paiement_recu',
            'body' => '{{1}} a payé {{2}} F pour {{3}} ({{4}}). Reste dû pour ce mois : {{5}} F.',
        ],
        'monthly_summary' => [
            'name' => 'loyerpro_resume_mensuel',
            'body' => 'Résumé de {{1}} : {{2}} F encaissés sur {{3}} F attendus ({{4}} %). Arriérés : {{5}} F. En retard : {{6}}',
        ],
    ],
];
