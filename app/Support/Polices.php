<?php

namespace App\Support;

/**
 * Polices de la marque servies par le site lui-même (dossier public/fonts) :
 * - Barlow 400 (texte) et 700 (titres), 22 Ko chacun ; les autres graisses se chargent si la page les utilise.
 * Les deux fichiers « latin » (français) sont préchargés dans l'en-tête : aucune attente, aucun saut d'affichage.
 */
final class Polices
{
    public static function aPrecharger(): array
    {
        return [asset('fonts/barlow-latin-400.woff2'), asset('fonts/barlow-latin-700.woff2')];
    }
}
