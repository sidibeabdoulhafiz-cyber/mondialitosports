<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

class Arbitre extends Model
{
    protected $fillable = [
        'nom',
        'prenom',
        'telephone',
        'photo',
        'est_actif',
    ];

    protected $casts = [
        'est_actif'=>'boolean'
    ];

    public function  fixtures()
    {
        return $this->hasMany(Fixture::class);
    }
}
