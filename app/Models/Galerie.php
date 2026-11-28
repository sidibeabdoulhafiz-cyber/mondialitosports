<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Galerie extends Model
{
    protected $fillable = [
        'tournoi_id',
        'titre',
        'image',
        'legende',
        'ordre',
        'est_active',
    ];

    //Relations

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }
}
