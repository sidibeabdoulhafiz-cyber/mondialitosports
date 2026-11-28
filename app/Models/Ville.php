<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ville extends Model
{
    protected $fillable = [
        'nom',
    ];

    // Une ville peut accueillir plusieurs tournois
    public function tournois(): HasMany
    {
        return $this->hasMany(Tournoi::class);
    }

    // Une ville peut avoir plusieurs équipes
    public function equipes(): HasMany
    {
        return $this->hasMany(Equipe::class);
    }

    // Une ville peut avoir plusieurs joueurs
    public function joueurs(): HasMany
    {
        return $this->hasMany(Joueur::class);
    }
}