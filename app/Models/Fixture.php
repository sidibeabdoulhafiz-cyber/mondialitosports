<?php

namespace App\Models;

use App\Concerns\changerStatut;
use App\Enums\StatutFixture;
use Illuminate\Database\Eloquent\Model;

class Fixture extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image', 'photo_vedette'];

    /**
     * Le classement de la poule suit toujours les résultats : il est recalculé dès qu'un match de poule
     * change de statut ou de score (y compris un 0-0 passé à « terminé »), ou est supprimé.
     */
    protected static function booted(): void
    {
        // Date changée après publication : on garde la date d'origine pour afficher « Reporté » / « Avancé ».
        static::saving(function (Fixture $f) {
            if (! $f->exists || ! $f->isDirty('date_planifie') || ($f->statut?->value ?? $f->statut) === 'termine') {
                return;
            }
            $ancienne = $f->getOriginal('date_planifie');
            if (! $ancienne && ! $f->date_initiale) {
                return;   // première programmation : rien à signaler
            }
            $initiale = $f->date_initiale ?? $ancienne;
            if ($f->date_planifie && $f->date_planifie->equalTo($initiale)) {
                $f->date_initiale = $f->date_changee_at = $f->motif_report = null;   // retour à la date d'origine

                return;
            }
            $f->date_initiale = $initiale;
            $f->date_changee_at = now();
        });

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
        'gestionnaire_id',
        'terrain',
        'date_planifie',
        'date_reelle',
        'score_domicile',
        'score_exterieur',
        'statut',
        'num_match',
        'est_barrage',
        'tab_domicile',
        'tab_exterieur',
        'est_publie',
        'forfait',
        'forfait_vainqueur_id',
        'motif_report',
        'photo_vedette',
        'legende_vedette',
    ];
    protected $casts = [

        'date_planifie' => 'datetime',
        'date_reelle' => 'datetime',
        'operateur_jusqua' => 'datetime',
        'statut' => StatutFixture::class,
        'est_barrage' => 'boolean',
        'est_publie' => 'boolean',
        'date_initiale' => 'datetime',
        'date_changee_at' => 'datetime',
    ];


    /**
     * Changement de date à signaler au public, ou null.
     * type : reporte | avance | horaire | sans_date ; titre court (badge) ; texte ; initialement ; motif.
     */
    public function changementDate(): ?array
    {
        if (! $this->date_initiale || in_array($this->statut?->value ?? $this->statut, ['termine', 'encours'], true)) {
            return null;
        }

        return \App\Support\ChangementDate::decrire($this->date_initiale, $this->date_planifie, $this->motif_report, true);
    }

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

    /** Match qui doit forcément avoir un vainqueur : tableau final ou barrage (pas de nul possible). */
    public function exigeVainqueur(): bool
    {
        // Règlement « nul départagé par les critères » : le match peut finir nul, le tour est tranché à la clôture
        if (! $this->est_barrage && $this->tournoi?->regle_nul === 'criteres') {
            return false;
        }

        return (bool) $this->est_barrage || ! in_array($this->typePhase(), [null, 'groupes'], true);
    }

    public function estNul(): bool
    {
        return $this->score_domicile !== null && $this->score_exterieur !== null && (int) $this->score_domicile === (int) $this->score_exterieur;
    }

    public function aTirsAuBut(): bool
    {
        return $this->tab_domicile !== null && $this->tab_exterieur !== null && (int) $this->tab_domicile !== (int) $this->tab_exterieur;
    }

    /** Vainqueur d'un match terminé : au score, sinon aux tirs au but. null = pas encore de vainqueur. */
    public function vainqueurId(): ?int
    {
        if ($this->statut?->value !== 'termine' || $this->score_domicile === null || $this->score_exterieur === null) {
            return null;
        }
        if (! $this->estNul()) {
            return (int) ($this->score_domicile > $this->score_exterieur ? $this->equipe_domicile_id : $this->equipe_exterieur_id);
        }
        if ($this->forfait === 'double') {
            return $this->forfait_vainqueur_id ? (int) $this->forfait_vainqueur_id : null;
        }
        if ($this->exigeVainqueur() && $this->aTirsAuBut()) {
            return (int) ($this->tab_domicile > $this->tab_exterieur ? $this->equipe_domicile_id : $this->equipe_exterieur_id);
        }

        return null;
    }

    /** « Pen 4-3 » (tirs au but, dans l'ordre domicile - extérieur), ou null. */
    public function texteTirsAuBut(): ?string
    {
        return $this->estNul() && $this->exigeVainqueur() && $this->aTirsAuBut() && ! $this->forfait ? 'Pen '.$this->tab_domicile.'-'.$this->tab_exterieur : null;
    }

    /** Libellé principal (« Finale », « Demi-finales », « Poule A ») et précision éventuelle. */
    public function libellesPhase(): array
    {
        if ($this->est_barrage) {
            return [$this->libelleTour(), 'Place qualificative pour la phase finale'];
        }
        if ($this->poule) {
            return [$this->poule->nom, $this->phase?->nom ?? 'Phase de groupes'];
        }

        return [$this->libelleTour(), null];
    }

    /** Matchs visibles sur le site (un match peut être rendu privé par l'administration). */
    public function scopePublics($q)
    {
        return $q->where(fn ($w) => $w->where('est_publie', true)->orWhereNull('est_publie'));
    }

    /**
     * Nom du match à la place de son numéro : « Finale », « 2e demi-finale », « 3e quart de finale », « Barrage 1 »…
     * Rang = ordre du match dans sa phase (ordre du tableau).
     */
    public function libelleTour(): string
    {
        $type = $this->est_barrage ? 'barrage' : $this->typePhase();
        $freres = static::where('tournoi_id', $this->tournoi_id)
            ->when($this->est_barrage, fn ($q) => $q->where('est_barrage', true), fn ($q) => $q->where('phase_id', $this->phase_id)->where('est_barrage', false))
            ->orderBy('id')->pluck('id');
        $rang = max(1, (int) $freres->search($this->id) + 1);
        $seul = $freres->count() <= 1;
        $ord = fn (int $n, bool $fem) => $n === 1 ? ($fem ? '1re' : '1er') : $n.'e';

        if ($type === 'barrage') {
            return $seul ? 'Barrage' : 'Barrage '.$rang;
        }
        if (in_array($type, ['troisieme_place', 'petite_finale'], true)) {
            return 'Match pour la 3e place';
        }
        if (in_array($type, [null, 'groupes'], true)) {
            return $this->phase?->nom ?? 'Match';
        }
        // Élimination tour par tour : le nom du tour (« Tour 1 », « Barrage pour la finale »…) et le numéro du match
        if (in_array($type, ['tour', 'barrage'], true)) {
            return ($this->phase?->nom ?? 'Tour').($seul ? '' : ' · match '.$rang);
        }

        // Le tour se déduit du nombre de matchs de la phase : 1 finale, 2 demies, 4 quarts, 8 huitièmes, 16 seizièmes
        return match (true) {
            $freres->count() <= 1 => 'Finale',
            $freres->count() <= 2 => $ord($rang, true).' demi-finale',
            $freres->count() <= 4 => $ord($rang, false).' quart de finale',
            $freres->count() <= 8 => $ord($rang, false).' huitième de finale',
            default => $ord($rang, false).' seizième de finale',
        };
    }

    /** Forfait : « Forfait de X », « Double forfait », ou null. */
    public function texteForfait(): ?string
    {
        return match ($this->forfait) {
            'domicile' => 'Forfait de '.($this->equipeDomicile?->nom ?? 'l’équipe à domicile'),
            'exterieur' => 'Forfait de '.($this->equipeExterieur?->nom ?? 'l’équipe à l’extérieur'),
            'double' => 'Double forfait',
            default => null,
        };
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

    /** Gestionnaire de match attitré (mission §7). */
    public function gestionnaire()
    {
        return $this->belongsTo(User::class, 'gestionnaire_id');
    }

    /** Personne qui a la main sur la feuille (verrou à durée limitée). */
    public function operateur()
    {
        return $this->belongsTo(User::class, 'operateur_id');
    }

    public function evenements()
    {
        return $this->hasMany(EvenementMatch::class)->orderBy('created_at')->orderBy('id');
    }
}
