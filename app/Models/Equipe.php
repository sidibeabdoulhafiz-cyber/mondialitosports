<?php

namespace App\Models;

use App\Concerns\changerStatut;
use App\Contracts\Payable;
use App\Enums\StatutEquipe;
use App\Models\Concerns\NettoieImages;
use App\Services\Carrieres;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Equipe extends Model implements Payable
{
    use NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['logo'];

    protected $fillable = [
        'tournoi_id',
        'club_id',
        'entraineur_id',
        'ville_id',
        'poule_id',
        'tete_de_serie',
        'president_id',
        'nom',
        'logo',
        'statut',
    ];

    use changerStatut;

    protected $casts = [
        'statut' => StatutEquipe::class,
        'deverrouillage_demande_at' => 'datetime',
        'deverrouille_jusqu_au' => 'datetime',
    ];

    /** Le tournoi de l'équipe est fermé : ni « inscriptions ouvertes » ni « en cours » (brouillon, terminé, annulé). */
    public function tournoiFerme(): bool
    {
        $st = $this->tournoi?->statut?->value ?? $this->tournoi?->statut;

        return ! in_array($st, ['ouvert', 'en_cours'], true);
    }

    /** Modification exceptionnelle accordée par l'administration, encore valable. */
    public function estDeverrouillee(): bool
    {
        return $this->deverrouille_jusqu_au !== null && $this->deverrouille_jusqu_au->isFuture();
    }

    /** Effectif et licences verrouillés pour le président (tournoi fermé, sans autorisation exceptionnelle en cours). */
    public function estVerrouillee(): bool
    {
        return $this->tournoiFerme() && ! $this->estDeverrouillee();
    }

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            StatutEquipe::EnAttente => 'En attente',
            StatutEquipe::Approuve => 'Equipe approuvée',
            StatutEquipe::Rejete => 'Equipe rejetée',
            StatutEquipe::Disqualifiee => 'Équipe disqualifiée',
        };
    }

    public function validerStatut($statut): void
    {
        if (! in_array($statut, array_column(StatutEquipe::cases(), 'value'))) {
            throw new \Exception('Statut invalide');
        }
    }

    // relations
    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    /** Une poule ne dépasse jamais le nombre d'équipes fixé par le tournoi (max_equipe_poule), même depuis l'administration. */
    protected static function booted(): void
    {
        // Chaque inscription rejoint son club (même président, même nom) : l'historique suit l'équipe.
        static::created(fn (Equipe $e) => $e->club_id ? null : app(Carrieres::class)->rattacherClub($e));

        static::saving(function (Equipe $e) {
            if (! $e->poule_id || ! $e->isDirty('poule_id')) {
                return;
            }
            $poule = Poule::with('tournoi')->find($e->poule_id);
            $max = (int) ($poule?->tournoi?->max_equipe_poule ?? 0);
            if ($poule && $max > 0 && static::where('poule_id', $poule->id)->whereKeyNot($e->id)->count() >= $max) {
                throw ValidationException::withMessages([
                    'poule_id' => $poule->nom.' est complète : '.$max.' équipes au maximum selon le règlement du tournoi.',
                ]);
            }
        });
    }

    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function entraineur()
    {
        return $this->belongsTo(Entraineur::class);
    }

    public function joueurs()
    {
        return $this->hasMany(Joueur::class);
    }

    /**
     * L'équipe est « encore en lice » : inscrite ou en attente, ni disqualifiée ni refusée,
     * et pas éliminée (non qualifiée une fois les qualifiés connus, ou battue en phase finale).
     */
    public function estEnLice(): bool
    {
        if (! in_array($this->statut, [StatutEquipe::Approuve, StatutEquipe::EnAttente], true)) {
            return false;
        }
        if (Qualification::where('tournoi_id', $this->tournoi_id)->exists()
            && ! Qualification::where('tournoi_id', $this->tournoi_id)->where('equipe_id', $this->id)->exists()) {
            return false;
        }

        return ! Croisement::where('tournoi_id', $this->tournoi_id)->whereNotNull('gagnant_id')->where('gagnant_id', '!=', $this->id)
            ->where(fn ($q) => $q->where('equipe1_id', $this->id)->orWhere('equipe2_id', $this->id))->exists();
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

    public function motifNonAnnulable(): ?string
    {
        $e = static::whereKey($this->id)->first() ?? $this;

        return match (true) {
            $e->statut === StatutEquipe::Approuve => 'L’équipe est déjà inscrite : contactez Mondialito Sports pour la retirer.',
            $e->statut === StatutEquipe::Rejete => 'Cette inscription a déjà été refusée.',
            $e->statut === StatutEquipe::Disqualifiee => 'Cette équipe a été disqualifiée.',
            $e->poule_id !== null => 'L’équipe est déjà placée dans une poule.',
            $e->fixturesDomicile()->exists() || $e->fixturesExterieur()->exists() => 'L’équipe a déjà des matchs au calendrier.',
            $e->licences()->exists() => 'Des licences ont déjà été délivrées à cette équipe.',
            in_array($e->tournoi?->statut?->value, ['en_cours', 'termine'], true) => 'Le tournoi a déjà commencé.',
            default => null,
        };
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
