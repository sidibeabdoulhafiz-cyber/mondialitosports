<?php

namespace App\Models;

use App\Enums\TypeBut;
use Illuminate\Database\Eloquent\Model;

class But extends Model
{
    protected $fillable = [
        'fixture_id',
        'joueur_id',
        'equipe_id',
        'minute',
        'uuid',
        'auteur_id',
        'type',
    ];

    /** Les événements annulés (corrections motivées) restent en base pour la traçabilité mais ne comptent plus nulle part. */
    protected static function booted(): void
    {
        static::addGlobalScope('valide', fn ($q) => $q->whereNull($q->getModel()->getTable().'.annule_at'));
    }

    protected $casts = [
        'annule_at' => 'datetime',
        'type' => TypeBut::class,
    ];

    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }

    public function joueur()
    {
        return $this->belongsTo(Joueur::class);
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }
}
