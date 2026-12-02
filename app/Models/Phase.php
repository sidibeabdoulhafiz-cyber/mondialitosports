<?php

namespace App\Models;

use App\Enums\StatutPhase;
use App\Enums\TypeCroisementEliminatoire;
use App\Enums\TypePhase;
use Illuminate\Database\Eloquent\Model;
use Nette\Utils\Type;

class Phase extends Model
{
    protected $fillable = [
        'tournoi_id',
        'nom',
        'type',
        'ordre',
        'type_croisement',
        'statut',
        'numero_tour',
        'regles',
    ];
     
    protected $casts = [
        'statut'=>StatutPhase::class,
        'type'=>TypePhase::class,
        'type_croisement'=>TypeCroisementEliminatoire::class,
        'regles'=>'array',
    ];


    public function fixtures()
    {
        return $this->hasMany(Fixture::class);
    }

    public function croisements()
    {
        return $this->hasMany(Croisement::class);
    }

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function poules(){
        return $this->hasMany(Poule::class);
    }
}
