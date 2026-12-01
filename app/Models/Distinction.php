<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Titre ou distinction d'une édition (mission §15). Visible sur le site seulement une fois validée par l'administration. */
class Distinction extends Model
{
    protected $fillable = ['tournoi_id', 'type', 'libelle', 'equipe_id', 'joueur_id', 'valeur', 'ordre'];

    protected $casts = ['valide_at' => 'datetime'];

    public const TYPES = [
        'champion' => 'Champion', 'finaliste' => 'Finaliste', 'troisieme' => 'Troisième',
        'meilleur_buteur' => 'Meilleur buteur', 'meilleur_joueur' => 'Meilleur joueur', 'meilleur_gardien' => 'Meilleur gardien',
        'fair_play' => 'Prix du fair-play', 'autre' => 'Distinction',
    ];

    /** Distinctions d'équipe (les autres récompensent un joueur). */
    public const D_EQUIPE = ['champion', 'finaliste', 'troisieme', 'fair_play'];

    public function scopeValidees($q)
    {
        return $q->where('statut', 'validee');
    }

    public function intitule(): string
    {
        return $this->type === 'autre' || filled($this->libelle) ? ($this->libelle ?: self::TYPES['autre']) : (self::TYPES[$this->type] ?? $this->type);
    }

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }

    public function joueur()
    {
        return $this->belongsTo(Joueur::class);
    }
}
