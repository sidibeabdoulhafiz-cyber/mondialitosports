<?php

namespace App\Models;

use App\Concerns\changerStatut;
use App\Enums\StatutFixture;
use Illuminate\Database\Eloquent\Model;

class Fixture extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image'];

    /**
     * Le classement de la poule suit toujours les résultats : il est recalculé dès qu'un match de poule
     * change de statut ou de score (y compris un 0-0 passé à « terminé »), ou est supprimé.
     */
    protected static function booted(): void
    {
        $recalculer = function (Fixture $f) {
            if ($f->poule_id && ($poule = Poule::find($f->poule_id))) {
                (new \App\Services\ClassementService())->recalculer($poule);
            }
        };
        static::saved(function (Fixture $f) use ($recalculer) {
            if ($f->wasChanged(['statut', 'score_domicile', 'score_exterieur', 'poule_id']) || $f->wasRecentlyCreated) {
                $recalculer($f);
            }
        });
        static::deleted($recalculer);

        // Alertes : coup d'envoi et score final
        static::saved(function (Fixture $f) {
            if (! $f->wasChanged('statut')) {
                return;
            }
            match ($f->statut?->value) {
                'encours' => \App\Events\MatchCommence::dispatch($f),
                'termine' => \App\Events\MatchTermine::dispatch($f),
                default => null,
            };
        });
    }

    use changerStatut;
    protected $fillable = [
        'tournoi_id',
        'image',
        'phase_id',
        'poule_id',
        'equipe_domicile_id',
        'equipe_exterieur_id',
        'arbitre_id',
        'terrain',
        'date_planifie',
        'date_reelle',
        'score_domicile',
        'score_exterieur',
        'statut',
        'num_match',
        'est_barrage',
    ];
    protected $casts = [

        'date_planifie' => 'datetime',
        'date_reelle' => 'datetime',
        'statut' => StatutFixture::class,
        'est_barrage' => 'boolean',
    ];


    public function validerStatut($statut): void
    {
        if (! in_array($statut, array_column(StatutFixture::cases(), 'value'))) {
            throw new \Exception("Statut invalide");
        }
    }



    //relation avec arbitre
    public function arbitre()
    {
        return $this->belongsTo(Arbitre::class);
    }
    //relation avec tournoi
    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }
    public function offresBillets()
    {
        return $this->hasMany(OffreBillet::class);
    }
    //relation avec phase
    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }

    /** Type de la phase (groupes, quart_finale, demi_finale, finale…). */
    public function typePhase(): ?string
    {
        $t = $this->phase?->type;

        return $t instanceof \BackedEnum ? $t->value : $t;
    }

    public function estFinale(): bool
    {
        return $this->typePhase() === 'finale';
    }

    /**
     * Niveau d'affichage de la phase sur les cartes :
     * « finale » (or), « medaille » (match pour la 3e place), « elimination » (tours à élimination directe), « groupes ».
     */
    public function niveauPhase(): string
    {
        return match ($this->typePhase()) {
            'finale' => 'finale',
            'troisieme_place' => 'medaille',
            null, 'groupes' => 'groupes',
            default => 'elimination',
        };
    }

    /** Libellé principal (« Finale », « Demi-finales », « Poule A ») et précision éventuelle. */
    public function libellesPhase(): array
    {
        if ($this->est_barrage) {
            return ['Barrage', 'Place qualificative pour la phase finale'];
        }
        if ($this->poule) {
            return [$this->poule->nom, $this->phase?->nom ?? 'Phase de groupes'];
        }

        return [$this->phase?->nom ?? 'Match', null];
    }

    /** Finale à venir dans les 7 jours (ou en cours) : carte dorée et compte à rebours. */
    public function finaleProche(): bool
    {
        $s = $this->statut?->value ?? $this->statut;

        return $this->estFinale() && ($s === 'encours' || ($s === 'planifie' && $this->date_planifie
            && $this->date_planifie->between(now()->subHours(3), now()->addDays(7))));
    }

    /** « Aujourd’hui », « Demain », « Dans 3 jours » pour la finale proche. */
    public function compteARebours(): ?string
    {
        if (! $this->date_planifie) {
            return null;
        }
        $jours = (int) now()->startOfDay()->diffInDays($this->date_planifie->copy()->startOfDay(), false);

        return match (true) {
            $jours <= 0 => 'Aujourd’hui',
            $jours === 1 => 'Demain',
            default => 'Dans '.$jours.' jours',
        };
    }
    public function poule()
    {
        return $this->belongsTo(Poule::class);
    }

    public function equipeDomicile()
    {
        return $this->belongsTo(Equipe::class, 'equipe_domicile_id');
    }

    public function equipeExterieur()
    {
        return $this->belongsTo(Equipe::class, 'equipe_exterieur_id');
    }

    //relation avec but
    public function buts()
    {
        return $this->hasMany(But::class, 'fixture_id');
    }
    //relation avec cartons
    public function cartons()
    {
        return $this->hasMany(Carton::class);
    }

    //relation avec fueille de match
    public function feuilleMatch()
    {
        return $this->hasOne(FeuilleMatch::class);
    }
}
