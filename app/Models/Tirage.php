<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tirage au sort d'un tour (mission §5) : préparé en brouillon (aperçu), puis publié par l'administration.
 * Un tirage publié n'est jamais modifié : il est « remplacé » par un nouveau, avec un motif, et tout est journalisé.
 */
class Tirage extends Model
{
    protected $fillable = ['tournoi_id', 'phase_id', 'numero_tour', 'methode', 'resultat', 'prepare_par'];

    protected $casts = ['resultat' => 'array', 'publie_at' => 'datetime'];

    protected $attributes = ['statut' => 'brouillon'];

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'publie_par');
    }
}
