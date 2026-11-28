<?php

namespace App\Services;

use App\Models\Equipe;
use App\Models\Poule;
use App\Models\Tournoi;

class TiragePouleService
{
     public function tirerAleatoire(Tournoi $tournoi): void
    {
        // 1. Récupérer toutes les équipes du tournoi
        $equipes = Equipe::where('tournoi_id', $tournoi->id)
            ->where('statut', 'approuve')
            ->get()
            ->shuffle(); // ← mélange aléatoire

        // 2. Récupérer les poules du tournoi
        $poules = Poule::where('tournoi_id', $tournoi->id)->get();
       
        
        // 3. Répartir les équipes dans les poules
        $equipes->each(function ($equipe, $index) use ($poules) {
            $poule = $poules[$index % $poules->count()];
            $equipe->update(['poule_id' => $poule->id]);
        });
    }

    
    public function __construct()
    {
        //
    }
}
