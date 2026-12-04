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

    /*
    | Paiement en ligne SasPay (Wave, Orange Money, MTN, Moov, carte) : page de paiement SasPay, confirmation automatique.
    | Tant que SASPAY_SECRET_KEY est vide, l'ancien parcours (lien Wave + justificatif) reste utilisé.
    | Test : clé sk_test_… (aucune transaction réelle). Production : clé sk_live_….
    */
    // Double authentification obligatoire pour entrer dans le back-office (désactivable en urgence)
    'admin_2fa_obligatoire' => (bool) env('ADMIN_2FA_OBLIGATOIRE', true),

    // Sauvegardes automatiques (storage/app/private/sauvegardes) : nombre de copies gardées
    'sauvegardes' => ['base' => (int) env('SAUVEGARDES_BASE', 7), 'fichiers' => (int) env('SAUVEGARDES_FICHIERS', 4)],

    'saspay' => [
        'cle' => env('SASPAY_SECRET_KEY', env('SASPAY_API_KEY')),
        'secret_webhook' => env('SASPAY_WEBHOOK_SECRET'),
        'pays' => env('SASPAY_PAYS', 'CI'),
        // Plus petit montant accepté par SasPay pour un paiement en ligne (constaté : 200 F CFA)
        'minimum' => (int) env('SASPAY_MINIMUM', 200),
        // Frais : toujours déduits de ce que reçoit Mondialito (App\Support\PrixPaiement::MODE_FRAIS = DEDUCTED).
        // Le prix affiché est le total payé par le client ; SASPAY_FRAIS n'est plus utilisé.
    ],

    // Lien marchand Wave Business (https://pay.wave.com/m/…). Le montant exact est ajouté automatiquement.
    'wave_link' => env('WAVE_LINK', ''),

    /*
    | Frais Mobile Money en Côte d'Ivoire (Wave, Orange Money, MTN MoMo, Moov Money), pour l'aide au calcul
    | sous les montants de l'administration. Encaissement : payé à chaque paiement. Retrait : payé quand
    | l'argent est envoyé vers votre compte (le fixe n'est payé qu'une fois par retrait groupé).
    */
    'frais' => [
        'encaissement_taux' => 3.9,
        'encaissement_min' => 8,
        'encaissement_min_des' => 200,
        'retrait_taux' => 3.2,
        'retrait_fixe' => 50,
        'petit_montant' => 1500,
    ],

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
