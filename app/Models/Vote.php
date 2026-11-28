<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Campagne de vote (distinction) : gratuite (une voix par compte) ou payante (voix achetées via Wave). */
class Vote extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image'];

    protected $fillable = ['tournoi_id', 'titre', 'slug', 'description', 'image', 'prix_voix', 'max_voix_par_achat', 'debut_at', 'fin_at', 'est_publie', 'resultats_publics'];

    protected $attributes = ['prix_voix' => 0, 'max_voix_par_achat' => 50, 'est_publie' => false, 'resultats_publics' => true];

    protected $casts = ['debut_at' => 'datetime', 'fin_at' => 'datetime', 'est_publie' => 'boolean', 'resultats_publics' => 'boolean', 'prix_voix' => 'integer'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function tournoi(): BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function candidats(): HasMany
    {
        return $this->hasMany(VoteCandidat::class)->orderBy('ordre')->orderBy('id');
    }

    public function participations(): HasMany
    {
        return $this->hasMany(VoteParticipation::class);
    }

    public function scopePublies(Builder $q): Builder
    {
        return $q->where('est_publie', true);
    }

    public function estGratuit(): bool
    {
        return $this->prix_voix === 0;
    }

    public function etat(): string
    {
        return match (true) {
            $this->debut_at && $this->debut_at->isFuture() => 'a_venir',
            $this->fin_at && $this->fin_at->isPast() => 'clos',
            default => 'ouvert',
        };
    }

    public function estOuvert(): bool
    {
        return $this->est_publie && $this->etat() === 'ouvert';
    }

    public function prixFormate(): string
    {
        return number_format($this->prix_voix, 0, ',', ' ').' F CFA';
    }

    /** Voix comptées par candidat [id => total] (seules les voix gratuites et les voix payées validées comptent). */
    public function totaux(): array
    {
        return $this->participations()->where('statut', 'comptee')
            ->selectRaw('vote_candidat_id, SUM(voix) as total')->groupBy('vote_candidat_id')
            ->pluck('total', 'vote_candidat_id')->map(fn ($v) => (int) $v)->all();
    }
}
