<?php

namespace App\Models;

use App\Concerns\changerStatut;
use App\Enums\StatutEquipe;
use Illuminate\Database\Eloquent\Model;

class Equipe extends Model implements \App\Contracts\Payable
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['logo'];

    protected $fillable = [
        'tournoi_id',
        'ville_id',
        'poule_id',
        'president_id',
        'nom',
        'logo',
        'statut',
    ];

    use changerStatut;

    protected $casts = [
        'statut' => StatutEquipe::class,
    ];

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            StatutEquipe::EnAttente => 'En attente',
            StatutEquipe::Approuve    => 'Equipe approuvée',
            StatutEquipe::Rejete   => 'Equipe rejetée',
        };
    }

    public function validerStatut($statut): void
    {
        if (! in_array($statut, array_column(StatutEquipe::cases(), 'value'))) {
            throw new \Exception("Statut invalide");
        }
    }

    //relations
    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function joueurs()
    {
        return $this->hasMany(Joueur::class);
    }

    public function userPresident()
    {
        return $this->belongsTo(User::class, 'president_id');
    }

    // Matchs où l'équipe joue à domicile
    public function fixturesDomicile()
    {
        return $this->hasMany(Fixture::class, 'equipe_domicile_id');
    }

    // Matchs où l'équipe joue à l'extérieur
    public function fixturesExterieur()
    {
        return $this->hasMany(Fixture::class, 'equipe_exterieur_id');
    }


    public function qualifications()
    {
        return $this->hasMany(Qualification::class);
    }
    public function ville()
    {
        return $this->belongsTo(Ville::class);
    }

    public function poule()
    {
        return $this->belongsTo(Poule::class);
    }

    public function buts()
    {
        return $this->hasMany(But::class);
    }
    //
    public function cartons()
    {
        return $this->hasMany(Carton::class);
    }
    //
    public function classements()
    {
        return $this->hasMany(Classement::class);
    }

    // Une équipe peut être equipe1 dans plusieurs croisements
    public function croisementsEquipe1()
    {
        return $this->hasMany(Croisement::class, 'equipe1_id');
    }

    // Une équipe peut être equipe2 dans plusieurs croisements
    public function croisementsEquipe2()
    {
        return $this->hasMany(Croisement::class, 'equipe2_id');
    }

    // Une équipe peut être champion dans plusieurs croisements
    public function croisementsGagnes()
    {
        return $this->hasMany(Croisement::class, 'gagnant_id');
    }


    // Le classement de l'équipe dans une poule précise
    public function classementDansPoule(int $pouleId): ?Classement
    {
        return $this->classements()
            ->where('poule_id', $pouleId)
            ->first();  // retourne null si pas trouvé
    }


    public function licences()
    {
        return $this->hasMany(Licence::class);
    }

    // ── Paiement de l'inscription ───────────────────────────────

    public function paiements()
    {
        return $this->morphMany(Paiement::class, 'payable');
    }

    public function libellePaiement(): string
    {
        return 'Inscription de '.$this->nom.' · '.($this->tournoi?->nom ?? 'tournoi');
    }

    /** Paiement validé par l'administration : l'équipe est inscrite et apparaît sur le site. */
    public function apresPaiementValide(Paiement $paiement): void
    {
        if ($this->statut === StatutEquipe::EnAttente) {
            $this->update(['statut' => StatutEquipe::Approuve]);
        }
    }

    /**
     * Inscription abandonnée avant paiement : l'équipe est retirée du tournoi (place et nom libérés,
     * le président peut se réinscrire). Une équipe déjà inscrite ou qui a joué n'est jamais supprimée.
     */
    public function apresAnnulation(Paiement $paiement): void
    {
        if ($this->statut === StatutEquipe::EnAttente && ! $this->fixturesDomicile()->exists() && ! $this->fixturesExterieur()->exists()) {
            $this->delete();
        }
    }
}
