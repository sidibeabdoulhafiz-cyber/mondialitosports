<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carousel extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image'];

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
