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
        'raison',
    ];

    protected $casts = [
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
