<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carousel extends Model
{
    protected $fillable = [
        'titre',
        'sous_titre',
        'image',
        'chemin',
        'ordre',
        'est_actif',
    ];

  protected $casts = [
        'est_actif'=>'boolean'
    ];
}
