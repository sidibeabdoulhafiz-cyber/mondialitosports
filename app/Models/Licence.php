<?php

namespace App\Models;

use App\Enums\StatutLicence;
use Illuminate\Database\Eloquent\Model;


class Licence extends Model
{
    protected $fillable = [
        'joueur_id',
        'equipe_id',
        'tournoi_id',
        'est_gratuit',
        'statut',
        'numero_licence',
        'expire_at',
    ];

    protected $casts = [
        'statut' => StatutLicence::class,
        'expire_at' => 'datetime',
        'est_gratuit' => 'boolean',
    ];

    //relations
    public function joueur()
    {
        return $this->belongsTo(Joueur::class);
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }
}
