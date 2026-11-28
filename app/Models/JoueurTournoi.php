<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JoueurTournoi extends Model
{
    //je reviens ici
    
    //les relations
    public function tournois()
    {
        return $this->belongsToMany(Tournoi::class, 'joueur_tournoi');
    }
    public function joueurs()
    {
        return $this->belongsToMany(Joueur::class, 'joueur_tournoi');
    }
}
