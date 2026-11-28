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
        'type',
    ];

    protected $casts = [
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
