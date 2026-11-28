<?php

namespace App\Filament\Support;

use App\Models\Tournoi;
use App\Support\TournoiCourant;
use Filament\Tables\Filters\SelectFilter;

/** Filtre « Tournoi » des listes, réglé par défaut sur le tournoi en cours de gestion. */
final class FiltreTournoi
{
    public static function make(string $colonne = 'tournoi_id', ?\Closure $requete = null): SelectFilter
    {
        $filtre = SelectFilter::make($colonne)->label('Tournoi')
            ->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id')->all())
            ->default(fn () => TournoiCourant::id());

        return $requete ? $filtre->query($requete) : $filtre;
    }
}
