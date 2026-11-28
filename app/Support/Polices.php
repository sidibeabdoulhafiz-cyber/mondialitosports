<?php

namespace App\Support;

/**
 * Polices de la marque servies par le site lui-même (dossier public/fonts) :
 * - DM Sans en police « variable » : un seul fichier de 37 Ko pour toutes les graisses (au lieu de 4) ;
 * - Bebas Neue pour les titres (14 Ko).
 * Les deux fichiers « latin » (français) sont préchargés dans l'en-tête : aucune attente, aucun saut d'affichage.
 */
final class Polices
{
    public static function aPrecharger(): array
    {
        return [asset('fonts/dm-sans-latin.woff2'), asset('fonts/bebas-neue-latin.woff2')];
    }
}
