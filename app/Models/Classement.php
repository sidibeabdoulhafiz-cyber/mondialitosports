<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classement extends Model
{
    protected $fillable = [
        'tournoi_id',
        'poule_id',
        'equipe_id',

        'rang',
        'points',
        'joue',
        'gagne',
        'nul',
        'defaite',
        'but_marque',
        'but_encaisse',
        'difference_but',
        'carton_jaune',
        'carton_rouge',
        'explication',
    ];

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function poule()
    {
        return $this->belongsTo(Poule::class);
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }
}
