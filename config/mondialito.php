<?php

/*
| Coordonnées publiques de Mondialito Sports (pied de page, page contact, données Google).
| Valeurs par défaut (.env). L'administration (Paramètres) peut les remplacer sans toucher au serveur.
| Un réseau laissé vide n'est pas affiché.
*/
return [
    'telephone' => env('MONDIALITO_TELEPHONE', '05 45 19 83 76'),
    'whatsapp' => env('MONDIALITO_WHATSAPP', '2250545198376'),
    'email' => env('MONDIALITO_EMAIL', 'mondialitosports@gmail.com'),
    'ville' => env('MONDIALITO_VILLE', 'Toumodi, Côte d’Ivoire'),

    // Lien marchand Wave Business (https://pay.wave.com/m/…). Le montant exact est ajouté automatiquement.
    'wave_link' => env('WAVE_LINK', ''),

    'reseaux' => [
        'Facebook' => env('MONDIALITO_FACEBOOK', 'https://www.facebook.com/MondialitoToumodi'),
        'Instagram' => env('MONDIALITO_INSTAGRAM'),
        'TikTok' => env('MONDIALITO_TIKTOK'),
        'YouTube' => env('MONDIALITO_YOUTUBE'),
        'X' => env('MONDIALITO_X'),
    ],

    // Notifications Web Push (standard VAPID, sans Firebase). Clés créées par « php artisan push:cles ».
    // Ne changez jamais les clés une fois en ligne : les abonnements existants deviendraient inutilisables.
    'push' => [
        'cle_publique' => env('VAPID_PUBLIC_KEY'),
        'cle_privee' => env('VAPID_PRIVATE_KEY'),
        'contact' => env('VAPID_SUBJECT', 'mailto:'.env('MONDIALITO_EMAIL', 'mondialitosports@gmail.com')),
        // Envois automatiques (réglables dans Admin → Paramètres)
        'auto' => [
            'actualites' => true,
            'matchs' => true,
            'tournois' => true,
            'suivi' => true,     // buts et cartons, pour les personnes qui suivent un tournoi
        ],
    ],
];
