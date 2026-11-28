<?php

namespace App\Models;

use App\Enums\StatutTournoi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Concerns\changerStatut;
use App\Enums\ChoixDerniereEquipe;

class Tournoi extends Model
{
    protected $fillable = [
        'type_tournoi_id',
        'ville_id',
        'champion_id',
        'nom',
        'slug',
        'description',
        'est_mondialito',
        'organisateur',
        'parrain',
        'mis_en_avant',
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
        'montant_inscription',
        'licences_gratuites',
        'statut',
    ];

    protected $casts = [
        'statut'      => StatutTournoi::class,
        'choix_derniere_equipe'      => ChoixDerniereEquipe::class,
        'est_mondialito' => 'boolean',
        'mis_en_avant' => 'boolean',
        'date_debut'  => 'datetime',
        'date_fin'    => 'datetime',
    ];

    // ── Parents ────────────────────────────────────────────────────────

    /**
     * Le slug (adresse lisible du tournoi) est toujours unique :
     * deux tournois du même nom deviennent « mondialito-2026 » et « mondialito-2026-2 ».
     */
    protected static function booted(): void
    {
        static::saving(function (Tournoi $t) {
            $base = \Illuminate\Support\Str::slug($t->slug ?: $t->nom) ?: 'tournoi';
            $slug = $base;
            $n = 2;
            while (static::where('slug', $slug)->when($t->exists, fn ($q) => $q->whereKeyNot($t->getKey()))->exists()) {
                $slug = $base.'-'.$n++;
            }
            $t->slug = $slug;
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

    // Champion du tournoi — FK ambiguë car modèle = Equipe pas Champion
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
        return match ($this->statut) {
            StatutTournoi::Brouillon => 'Brouillon',
            StatutTournoi::Ouvert    => 'Inscriptions ouvertes',
            StatutTournoi::EnCours   => 'En cours',
            StatutTournoi::Termine   => 'Terminé',
        };
    }
    public function getTypesTournoiProperty()
    {
        return TypeTournoi::all();
    }

    public function getEstTermineAttribute(): bool
    {
        return $this->statut === StatutTournoi::Termine;
    }
    //Changement des statuts factorisé
    use changerStatut;
    public function validerStatut($statut): void
    {
        if (! in_array($statut, array_column(StatutTournoi::cases(), 'value'))) {
            throw new \Exception("Statut invalide");
        }
    }

    /** Qui organise : « Mondialito Sports » ou le propriétaire du tournoi accompagné par Mondialito. */
    public function getOrganiseParAttribute(): string
    {
        return $this->est_mondialito || blank($this->organisateur) ? 'Mondialito Sports' : $this->organisateur;
    }

    /** Visible sur le site (les brouillons restent dans l'administration). */
    public function estPublic(): bool
    {
        return $this->statut !== StatutTournoi::Brouillon;
    }

    /**
     * Le « tournoi actif » (bouton du site) : celui choisi dans l'administration (« Mettre en avant »).
     * À défaut : celui en cours, sinon le prochain, sinon le dernier terminé.
     */
    public static function actif(): ?self
    {
        $choisi = static::where('mis_en_avant', true)->where('statut', '!=', 'brouillon')->first();
        if ($choisi) {
            return $choisi;
        }

        return static::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->first();
    }
}
