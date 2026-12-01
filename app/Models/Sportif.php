<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * La personne derrière les fiches « joueur » : une fiche par équipe et par tournoi, un seul sportif.
 * Sa carrière (buts, cartons, tournois, distinctions) est calculée à partir de toutes ses fiches.
 */
class Sportif extends Model
{
    protected $fillable = ['slug', 'prenom', 'nom', 'cle', 'date_naissance', 'photo'];

    protected $casts = ['date_naissance' => 'date'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function joueurs(): HasMany
    {
        return $this->hasMany(Joueur::class);
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }
}
