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

    // Page « À propos » (une photo dans storage/app/public/… s'affiche à la place des initiales)
    'fondateur' => [
        'nom' => env('MONDIALITO_FONDATEUR', 'BAMBA Karim'),
        'role' => env('MONDIALITO_FONDATEUR_ROLE', 'Fondateur et directeur'),
        'photo' => env('MONDIALITO_FONDATEUR_PHOTO'),
    ],

    // Lien marchand Wave Business (https://pay.wave.com/m/…). Le montant exact est ajouté automatiquement.
    'wave_link' => env('WAVE_LINK', ''),

    'reseaux' => [
        'Facebook' => env('MONDIALITO_FACEBOOK', 'https://www.facebook.com/MondialitoToumodi'),
        'Instagram' => env('MONDIALITO_INSTAGRAM'),
        'TikTok' => env('MONDIALITO_TIKTOK'),
        'YouTube' => env('MONDIALITO_YOUTUBE'),
        'X' => env('MONDIALITO_X'),
    ],
];
