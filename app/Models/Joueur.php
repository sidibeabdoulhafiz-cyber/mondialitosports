<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Joueur extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['photo'];

    protected $fillable = [
        'equipe_id',
        'poste_id',
        'nom',
        'prenom',
        'photo',
        'dorsard',
        'poids',
        'taille',
        'date_naissance',
        'est_actif',
    ];

    public function scopeActifs($q)
    {
        return $q->where(fn ($w) => $w->where('est_actif', true)->orWhereNull('est_actif'));
    }

    /** Le joueur a déjà marqué ou reçu un carton : on ne le supprime plus, on le désactive. */
    public function aUnHistorique(): bool
    {
        return $this->buts()->exists() || $this->cartons()->exists();
    }

    protected $casts = [
        'date_naissance' => 'datetime',
        'retrait_demande_at' => 'datetime',
    ];

    //relation avec arbitre
    public function equipe()
    {
        return $this->belongsTo(Equipe::class,);
    }
    
    public function poste()
    {
        return $this->belongsTo(Poste::class,);
    }

    public function buts()
    {
        return $this->hasMany(But::class,);
    }


    public function cartons()
    {
        return $this->hasMany(Carton::class);
    }

    public function licences()
    {
        return $this->hasMany(Licence::class);
    }
}
