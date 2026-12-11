<?php

namespace App\Models;

use App\Concerns\changerStatut;
use App\Enums\ChoixDerniereEquipe;
use App\Enums\StatutEquipe;
use App\Enums\StatutTournoi;
use App\Enums\SystemeCroisement;
use App\Events\InscriptionsOuvertes;
use App\Models\Concerns\NettoieImages;
use App\Support\ChangementDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tournoi extends Model
{
    use NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['logo', 'photo_couverture', 'reglement_pdf'];

    protected $fillable = [
        'type_tournoi_id',
        'ville_id',
        'theme_tournoi_id',
        'champion_id',
        'nom',
        'slug',
        'description',
        'est_mondialito',
        'organisateur',
        'parrain',
        'mis_en_avant',
        'est_epingle',
        'ordre_epingle',
        'logo',
        'photo1',
        'photo2',
        'photo_couverture',
        'date_debut',
        'date_fin',
        'max_equipe',
        'max_equipe_poule',
        'nbr_equipe_qualifie_poule',
        'choix_derniere_equipe',
        'systeme_croisement',
        'score_forfait',
        'montant_inscription',
        'licences_gratuites',
        'licences_supplementaires_max',
        'max_joueurs_equipe',
        'prix_licence',
        'reglement_pdf',
        'statut',
        'motif_report',
        'tirage_at',
        'tirage_lieu',
        'tirage_infos',
        'tirage_rappel_auto',
        'format_competition',
        'regles_elimination',
        'mode_elimination',
        'regle_impair',
        'regle_nul',
        'criteres',
        'bareme_fair_play',
        'regles_phases',
        'etapes',
        'petite_finale',
        'tableau_final',
        'est_archive',
        'numero_edition',
        'historique_publie',
        'bilan',
    ];

    protected $casts = [
        'statut' => StatutTournoi::class,
        'choix_derniere_equipe' => ChoixDerniereEquipe::class,
        'systeme_croisement' => SystemeCroisement::class,
        'est_mondialito' => 'boolean',
        'mis_en_avant' => 'boolean',
        'est_epingle' => 'boolean',
        'date_debut' => 'datetime',
        'date_fin' => 'datetime',
        'date_debut_initiale' => 'date',
        'date_fin_initiale' => 'date',
        'date_changee_at' => 'datetime',
        'tirage_at' => 'datetime',
        'tirage_rappel_auto' => 'boolean',
        'tirage_tableau' => 'array',
        'criteres' => 'array',
        'bareme_fair_play' => 'array',
        'regles_phases' => 'array',
        'etapes' => 'array',
        'petite_finale' => 'boolean',
        'tableau_final' => 'array',
        'est_archive' => 'boolean',
        'numero_edition' => 'integer',
        'ordre_tirage' => 'array',
        'historique_publie' => 'boolean',
        'tirage_rappel_envoye_at' => 'datetime',
    ];

    // ── Parents ────────────────────────────────────────────────────────

    /**
     * Le slug (adresse lisible du tournoi) est toujours unique :
     * deux tournois du même nom deviennent « mondialito-2026 » et « mondialito-2026-2 ».
     */
    protected static function booted(): void
    {
        // Dates changées : on garde les dates d'origine pour afficher « Reporté » / « Avancé ».
        // Nouvelle date de tirage : le rappel de la veille pourra repartir
        static::saved(function (Tournoi $t) {
            if ($t->wasChanged('tirage_at')) {
                static::whereKey($t->getKey())->update(['tirage_rappel_envoye_at' => null]);
                $t->setRawAttributes(array_merge($t->getAttributes(), ['tirage_rappel_envoye_at' => null]), true);
            }
        });

        static::saving(function (Tournoi $t) {
            if (! $t->exists || ! $t->isDirty('date_debut') || ! $t->getOriginal('date_debut')) {
                return;
            }
            $initiale = $t->date_debut_initiale ?? $t->getOriginal('date_debut');
            if ($t->date_debut && $t->date_debut->isSameDay($initiale)) {
                $t->date_debut_initiale = $t->date_fin_initiale = $t->date_changee_at = $t->motif_report = null;

                return;
            }
            $t->date_fin_initiale ??= $t->getOriginal('date_fin');
            $t->date_debut_initiale = $initiale;
            $t->date_changee_at = now();
        });

        static::saving(function (Tournoi $t) {
            $base = Str::slug($t->slug ?: $t->nom) ?: 'tournoi';
            $slug = $base;
            $n = 2;
            while (static::where('slug', $slug)->when($t->exists, fn ($q) => $q->whereKeyNot($t->getKey()))->exists()) {
                $slug = $base.'-'.$n++;
            }
            $t->slug = $slug;
        });

        // Un seul tournoi « mis en avant » à la fois
        static::saved(function (Tournoi $t) {
            if ($t->mis_en_avant && $t->wasChanged('mis_en_avant')) {
                static::whereKeyNot($t->getKey())->where('mis_en_avant', true)->update(['mis_en_avant' => false]);
            }
            // Alerte : inscriptions ouvertes
            if ($t->statut === StatutTournoi::Ouvert && ($t->wasRecentlyCreated || $t->wasChanged('statut'))) {
                InscriptionsOuvertes::dispatch($t);
            }
        });
    }

    public function typeTournoi(): BelongsTo
    {
        return $this->belongsTo(TypeTournoi::class);
    }

    public function ville(): BelongsTo
    {
        return $this->belongsTo(Ville::class);
    }

    // Champion du tournoi · FK ambiguë car modèle = Equipe pas Champion
    public function champion(): BelongsTo
    {
        return $this->belongsTo(Equipe::class, 'champion_id');
    }

    // ── Enfants ────────────────────────────────────────────────────────

    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class);
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(Qualification::class);
    }

    public function poules(): HasMany
    {
        return $this->hasMany(Poule::class);
    }

    /** Thème graphique de l'édition (cadre des écussons, symbole « VS »…), facultatif. */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(ThemeTournoi::class, 'theme_tournoi_id');
    }

    public function equipes(): HasMany
    {
        return $this->hasMany(Equipe::class);
    }

    public function fixtures(): HasMany
    {
        return $this->hasMany(Fixture::class);
    }

    public function classements(): HasMany
    {
        return $this->hasMany(Classement::class);
    }

    public function croisements(): HasMany
    {
        return $this->hasMany(Croisement::class);
    }

    // ── Accesseurs ─────────────────────────────────────────────────────

    public function getStatutLabelAttribute(): string
    {
        return $this->statut?->label() ?? '';
    }

    public function getTypesTournoiProperty()
    {
        return TypeTournoi::all();
    }

    public function getEstTermineAttribute(): bool
    {
        return $this->statut === StatutTournoi::Termine;
    }

    // Changement des statuts factorisé
    use changerStatut;

    public function validerStatut($statut): void
    {
        if (! in_array($statut, array_column(StatutTournoi::cases(), 'value'))) {
            throw new \Exception('Statut invalide');
        }
    }

    /** Qui organise : « Mondialito Sports » ou le propriétaire du tournoi accompagné par Mondialito. */
    public function getOrganiseParAttribute(): string
    {
        return $this->est_mondialito || blank($this->organisateur) ? 'Mondialito Sports' : $this->organisateur;
    }

    /** Pages du tournoi visibles sur le site (brouillons et tournois annulés restent dans l'administration). */
    public function estPublic(): bool
    {
        return ! in_array($this->statut, [StatutTournoi::Brouillon, StatutTournoi::Annule], true);
    }

    /** Tournois dont les pages sont publiques. */
    public function scopePublics($q)
    {
        return $q->whereNotIn('statut', ['brouillon', 'annule']);
    }

    /** Slug d'un tournoi par son id (mis en cache pour la requête : listes de matchs). */
    public static function slugDe(int $id): ?string
    {
        static $cache = [];

        return $cache[$id] ??= static::whereKey($id)->value('slug');
    }

    /** Image de couverture (bandeau de l'accueil, page du tournoi), à défaut le logo. */
    public function getImageCouvertureAttribute(): ?string
    {
        return $this->photo_couverture ?: null;
    }

    /**
     * Le « tournoi actif » (bouton du site) : celui choisi dans l'administration (« Mettre en avant »).
     * À défaut : celui en cours, sinon le prochain, sinon le dernier terminé.
     */
    public static function actif(): ?self
    {
        // Seul un tournoi « en cours » ou « inscriptions ouvertes » est actif : sinon, ni bouton ni mise en avant sur le site.
        return static::whereIn('statut', ['en_cours', 'ouvert'])
            ->orderByDesc('mis_en_avant')
            ->orderByRaw("case statut when 'en_cours' then 0 else 1 end")
            ->latest('date_debut')
            ->first();
    }

    /** Changement des dates du tournoi à signaler au public, ou null (voir Fixture::changementDate). */
    public function changementDate(): ?array
    {
        if (! $this->date_debut_initiale || ($this->statut?->value ?? $this->statut) === 'termine') {
            return null;
        }

        return ChangementDate::decrire($this->date_debut_initiale, $this->date_debut, $this->motif_report, false, $this->date_fin_initiale);
    }

    /** Format « élimination directe » : un tableau dès le premier tour, sans poules. */
    public function estElimination(): bool
    {
        return $this->format_competition === 'elimination';
    }

    /** Élimination conduite tour après tour par le moteur (tirage à chaque étape) : tour par tour, Challenge, personnalisé. */
    public function estParTours(): bool
    {
        return $this->estElimination() && in_array($this->mode_elimination, ['tour_par_tour', 'challenge', 'personnalise'], true);
    }

    /** Élimination décrite par une suite d'étapes configurées (Challenge, personnalisé). */
    public function estParEtapes(): bool
    {
        return $this->estElimination() && in_array($this->mode_elimination, ['challenge', 'personnalise'], true);
    }

    /** Le tirage au sort a eu lieu : au moins une équipe est placée dans une poule. */
    public function tirageFait(): bool
    {
        return $this->estElimination() ? filled($this->tirage_tableau['duels'] ?? null) : $this->equipes()->whereNotNull('poule_id')->exists();
    }

    /** Tirage annoncé, pas encore fait (affiché jusqu'à 3 h après l'heure prévue). */
    public function tirageAVenir(): bool
    {
        return $this->tirage_at && $this->tirage_at->greaterThan(now()->subHours(3)) && ! $this->tirageFait();
    }

    /**
     * Le tirage ne concerne que l'administration et les présidents des équipes inscrites
     * (en attente ou approuvées) : eux seuls voient son rappel sur le site.
     */
    public function tirageConcerne(?User $u): bool
    {
        if (! $u) {
            return false;
        }
        if ($u->estAdmin()) {
            return true;
        }

        return $this->equipes()->where('president_id', $u->id)
            ->whereIn('statut', [StatutEquipe::Approuve, StatutEquipe::EnAttente])->exists();
    }

    /** « Aujourd'hui », « Demain », « Dans 5 jours ». */
    public function compteTirage(): ?string
    {
        if (! $this->tirage_at) {
            return null;
        }
        $jours = (int) now()->startOfDay()->diffInDays($this->tirage_at->copy()->startOfDay(), false);

        return match (true) {
            $jours <= 0 => 'Aujourd’hui',
            $jours === 1 => 'Demain',
            default => 'Dans '.$jours.' jours',
        };
    }

    public function distinctions(): HasMany
    {
        return $this->hasMany(Distinction::class)->orderBy('ordre')->orderBy('id');
    }

    /** Tournois terminés dont l'administration a publié la page d'historique. */
    public function scopeDansHistorique($q)
    {
        return $q->where('statut', StatutTournoi::Termine->value)->where('historique_publie', true);
    }
}
