<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Réglage du site modifiable dans l'administration (clé / valeur). */
class Parametre extends Model
{
    protected $primaryKey = 'cle';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['cle', 'valeur'];
}
