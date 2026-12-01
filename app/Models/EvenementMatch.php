<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Journal d'un match : chaque action (but, carton, remplacement, incident, correction, début, fin, prise de main,
 * validation) avec son auteur et son heure. Les lignes ne sont jamais modifiées ni supprimées.
 */
class EvenementMatch extends Model
{
    protected $table = 'evenements_match';

    protected $fillable = ['uuid', 'fixture_id', 'type', 'equipe_id', 'joueur_id', 'joueur_entrant_id', 'minute', 'details', 'motif', 'cible_type', 'cible_id', 'auteur_id'];

    public const LIBELLES = [
        'debut' => 'Coup d’envoi', 'fin' => 'Fin du match', 'reouverture' => 'Match rouvert',
        'but' => 'But', 'carton' => 'Carton', 'remplacement' => 'Remplacement', 'incident' => 'Incident',
        'correction' => 'Correction', 'main' => 'Prise de main', 'liberation' => 'Main rendue', 'transfert' => 'Main transférée',
        'validation' => 'Feuille validée', 'rapport' => 'Rapport',
    ];

    public function libelle(): string
    {
        return self::LIBELLES[$this->type] ?? ucfirst($this->type);
    }

    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function joueur()
    {
        return $this->belongsTo(Joueur::class);
    }

    public function joueurEntrant()
    {
        return $this->belongsTo(Joueur::class, 'joueur_entrant_id');
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }

    public function cible()
    {
        return $this->morphTo()->withoutGlobalScopes();
    }
}
