<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Annonce extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image'];

    public const EMPLACEMENTS = [
        'accueil' => 'Page d’accueil',
        'actualites' => 'Actualités (liste et articles)',
        'tournoi' => 'Rubrique Tournoi',
    ];

    protected $fillable = [
        'titre', 'texte', 'image', 'lien', 'libelle_bouton', 'annonceur',
        'emplacements', 'debut_at', 'fin_at', 'ordre', 'est_active', 'tournoi_id', 'fixture_id',
    ];

    protected $casts = [
        'emplacements' => 'array',
        'debut_at' => 'date',
        'fin_at' => 'date',
        'est_active' => 'boolean',
    ];

    /** Annonces visibles aujourd'hui à un emplacement donné. */
    public function scopeVisibles(Builder $q, string $emplacement): Builder
    {
        return $q->where('est_active', true)
            ->where(fn ($q) => $q->whereNull('debut_at')->orWhereDate('debut_at', '<=', today()))
            ->where(fn ($q) => $q->whereNull('fin_at')->orWhereDate('fin_at', '>=', today()))
            ->whereJsonContains('emplacements', $emplacement)
            ->orderBy('ordre')
            ->latest('id');
    }

    public function getEstEnLigneAttribute(): bool
    {
        return $this->est_active
            && (! $this->debut_at || $this->debut_at->lte(today()))
            && (! $this->fin_at || $this->fin_at->gte(today()));
    }

    public function tournoi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function fixture(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }
}
