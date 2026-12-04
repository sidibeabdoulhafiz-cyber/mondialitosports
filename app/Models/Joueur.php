<?php

namespace App\Models;

use App\Models\Concerns\NettoieImages;
use App\Services\Carrieres;
use Illuminate\Database\Eloquent\Model;

class Joueur extends Model
{
    use NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['photo'];

    protected $fillable = [
        'equipe_id',
        'sportif_id',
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

    protected static function booted(): void
    {
        // La fiche rejoint la carrière du sportif (voir App\Services\Carrieres pour les règles anti-homonymes).
        static::saved(function (Joueur $j) {
            // Le « joueur inconnu » d'une équipe n'a pas de carrière
            if (! $j->inconnu && (! $j->sportif_id || $j->wasChanged(['nom', 'prenom', 'date_naissance']))) {
                app(Carrieres::class)->rattacherSportif($j);
            }
        });
    }

    public function sportif()
    {
        return $this->belongsTo(Sportif::class);
    }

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
        'inconnu' => 'boolean',
    ];

    /**
     * Nom à afficher au public : « Buteur inconnu » pour le joueur qui porte les buts sans buteur connu
     * (anciennes éditions) ; sinon prénom et nom.
     */
    public function nomPublic(string $inconnu = 'Buteur inconnu'): string
    {
        return $this->inconnu ? $inconnu : trim($this->prenom.' '.$this->nom);
    }

    public function scopeConnus($q)
    {
        return $q->where('joueurs.inconnu', false);
    }

    // relation avec arbitre
    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }

    public function poste()
    {
        return $this->belongsTo(Poste::class);
    }

    public function buts()
    {
        return $this->hasMany(But::class);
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
