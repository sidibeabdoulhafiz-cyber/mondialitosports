<?php

namespace App\Support;

use App\Models\Tournoi;

/** Calculs de format partagés par l'administration, la qualification et le schéma du tournoi. */
class FormatTournoi
{
    public const TAILLES = [2, 4, 8, 16, 32];

    /** Taille du tableau final pour n qualifiés directs : la plus petite parmi 2, 4, 8, 16, 32 qui les contient. */
    public static function placesPour(int $qualifies): int
    {
        foreach (self::TAILLES as $t) {
            if ($qualifies <= $t) {
                return $t;
            }
        }

        return 32;
    }

    public static function nombrePoules(Tournoi $t): int
    {
        $existantes = $t->relationLoaded('poules') ? $t->poules->count() : $t->poules()->count();
        if ($existantes > 0) {
            return $existantes;
        }

        return (int) ceil(max(0, (int) $t->max_equipe) / max(1, (int) $t->max_equipe_poule));
    }

    /** [poules, qualifiés directs, places du tableau, places à compléter] */
    public static function resume(Tournoi $t): array
    {
        $poules = self::nombrePoules($t);
        $directs = $poules * max(0, (int) $t->nbr_equipe_qualifie_poule);
        $places = self::placesPour($directs);

        return [$poules, min($directs, $places), $places, max(0, $places - $directs)];
    }

    /** Nom du premier tour éliminatoire pour un tableau de n places. */
    public static function premierTour(int $places): string
    {
        return match (true) {
            $places <= 2 => 'Finale',
            $places <= 4 => 'Demi-finales',
            $places <= 8 => 'Quarts de finale',
            $places <= 16 => 'Huitièmes de finale',
            default => 'Seizièmes de finale',
        };
    }
}
