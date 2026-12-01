<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeuilleMatch extends Model
{
    /** Nom réel de la table (Laravel aurait cherché « feuille_matches »). */
    protected $table = 'feuille_matchs';

    protected $fillable = [
        'fixture_id',
        'observations',
        'est_active',
        'validated_at',
        'valide_par',
    ];

    protected $casts = [
        'validated_at' => 'datetime'
    ];

    //relations
    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }
}
