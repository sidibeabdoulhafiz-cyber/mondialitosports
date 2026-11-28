<?php

namespace App\Support;

use App\Models\Tournoi;

/**
 * « Tournoi de travail » de l'administration : le tournoi sur lequel l'administrateur travaille.
 * Toutes les pages Compétition (équipes, poules, matchs, classements, phases, joueurs) s'ouvrent dessus,
 * au lieu de demander le tournoi à chaque page. Changeable depuis le menu ou n'importe quelle page.
 */
final class TournoiCourant
{
    private const CLE = 'admin.tournoi_courant';

    public static function id(): ?int
    {
        $demande = (int) request()->query('tournoi');
        if ($demande && Tournoi::whereKey($demande)->exists()) {
            self::definir($demande);

            return $demande;
        }
        $id = (int) session(self::CLE);
        if ($id && Tournoi::whereKey($id)->exists()) {
            return $id;
        }
        $defaut = Tournoi::actif()?->id ?? Tournoi::latest('date_debut')->value('id');
        if ($defaut) {
            self::definir($defaut);
        }

        return $defaut;
    }

    public static function tournoi(): ?Tournoi
    {
        $id = self::id();

        return $id ? Tournoi::find($id) : null;
    }

    public static function definir(?int $id): void
    {
        if ($id) {
            session([self::CLE => $id]);
        }
    }
}
