<?php

/*
 * Palettes de couleurs LoyerPro.
 *
 * Palette par défaut : APP_THEME dans .env (ocre | vert | marine).
 * Pour comparer sans toucher au .env, ajouter ?palette=ocre, ?palette=marine ou ?palette=vert à n'importe
 * quelle URL : le choix est gardé dans un cookie pour ce navigateur (?palette=defaut l'efface).
 *
 * Les couleurs de l'interface sont dans resources/css/app.css ; ici, seulement les quelques
 * couleurs utilisées hors CSS Tailwind (PDF, barre du navigateur mobile, manifest de l'app installée).
 * Icônes de l'app : public/icons/{palette}/.
 */
return [
    'default' => env('APP_THEME') ?: 'ocre',

    'palettes' => [
        'ocre' => [
            'label' => 'Bleu marine et jaune ocre',
            'primary' => '#1b2a4a',   // marine (forest-800)
            'dark' => '#14203a',      // forest-900
            'accent' => '#f0c766',    // ocre clair (lime-200)
            'accent_soft' => '#faecc8', // lime-100
            'header' => '#1b2a4a',   // en-tête de l'app (forest-800) = barre d'état du téléphone
            'background' => '#faf7f0', // cream (fond, écran de démarrage de l'app installée)
        ],
        'vert' => [
            'label' => 'Vert forêt et lime',
            'primary' => '#1f4f34',   // titres, bordures (forest-700)
            'dark' => '#143322',      // barre du navigateur (forest-900)
            'accent' => '#d8f99d',    // en-têtes de tableau (lime-200)
            'accent_soft' => '#ebfccb', // tampon « PAYÉ » (lime-100)
            'header' => '#1a412b',   // en-tête de l'app (forest-800) = barre d'état du téléphone
            'background' => '#faf7f0',
        ],
        'marine' => [
            'label' => 'Bleu marine et terracotta',
            'primary' => '#1f3459',   // marine-700
            'dark' => '#12203a',      // marine-900
            'accent' => '#f6cbb4',    // terracotta-200
            'accent_soft' => '#fbe5d9', // terracotta-100
            'header' => '#192b4b',   // en-tête de l'app (forest-800) = barre d'état du téléphone
            'background' => '#faf6f1',
        ],
    ],
];
