<?php

namespace App\Models;

use App\Enums\TypeBut;
use App\Enums\TypeCarton;
use Illuminate\Database\Eloquent\Model;

class Carton extends Model
{
    protected $fillable = [
        'fixture_id',
        'joueur_id',
        'equipe_id',
        'type',
        'minute',
        'uuid',
        'auteur_id',
        'raison',
    ];

    /** Les événements annulés (corrections motivées) restent en base pour la traçabilité mais ne comptent plus nulle part. */
    protected static function booted(): void
    {
        static::addGlobalScope('valide', fn ($q) => $q->whereNull($q->getModel()->getTable().'.annule_at'));
    }

    protected $casts = [
        'annule_at' => 'datetime',
        'type' => TypeCarton::class,
    ];

    
    //Les relations
    public function joueur()
    {
        return $this->belongsTo(Joueur::class);
    }

    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }
}
