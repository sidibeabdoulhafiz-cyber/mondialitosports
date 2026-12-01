<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Entraîneur (coach) d'une ou plusieurs équipes, suivi d'un tournoi à l'autre. Seul son nom est public. */
class Entraineur extends Model
{
    protected $table = 'entraineurs';

    protected $fillable = ['slug', 'prenom', 'nom', 'cle', 'ajoute_par'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function equipes(): HasMany
    {
        return $this->hasMany(Equipe::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ajoute_par');
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }
}
