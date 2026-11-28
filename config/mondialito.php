<?php

/*
| Coordonnées publiques de Mondialito Sports (pied de page, page contact, données Google).
| Modifiables dans le .env sans toucher au code. Un réseau laissé vide n'est pas affiché.
*/
return [
    'telephone' => env('MONDIALITO_TELEPHONE', '05 45 19 83 76'),
    'whatsapp' => env('MONDIALITO_WHATSAPP', '2250545198376'),
    'email' => env('MONDIALITO_EMAIL', 'mondialitosports@gmail.com'),
    'ville' => env('MONDIALITO_VILLE', 'Toumodi, Côte d’Ivoire'),

    'reseaux' => [
        'Facebook' => env('MONDIALITO_FACEBOOK'),
        'Instagram' => env('MONDIALITO_INSTAGRAM'),
        'TikTok' => env('MONDIALITO_TIKTOK'),
    ],
];
