<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Une offre de billets (entrée d'un match ou pass tournoi), paramétrée par l'administration. */
class OffreBillet extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image'];

    protected $table = 'offres_billets';

    protected $fillable = ['tournoi_id', 'fixture_id', 'libelle', 'description', 'image', 'prix', 'quota', 'max_par_commande', 'vente_fin_at', 'est_active', 'visible_autres_tournois'];

    protected $attributes = ['est_active' => true, 'max_par_commande' => 10];

    protected $casts = ['vente_fin_at' => 'datetime', 'est_active' => 'boolean', 'visible_autres_tournois' => 'boolean', 'prix' => 'integer', 'quota' => 'integer'];

    public function tournoi(): BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(CommandeBillet::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** Offres visibles du public : actives et encore en vente. */
    public function scopeEnVente(Builder $q): Builder
    {
        return $q->where('est_active', true)->where(fn ($q) => $q->whereNull('vente_fin_at')->orWhere('vente_fin_at', '>', now()));
    }

    /** Places déjà prises : billets payés + commandes en cours de paiement (réservées 24 h, ou tant que le reçu est à vérifier). */
    public function placesPrises(): int
    {
        return (int) $this->commandes()->reservantes()->sum('quantite');
    }

    public function placesRestantes(): ?int
    {
        return $this->quota === null ? null : max(0, $this->quota - $this->placesPrises());
    }

    public function estEnVente(): bool
    {
        return $this->est_active && (! $this->vente_fin_at || $this->vente_fin_at->isFuture()) && $this->placesRestantes() !== 0;
    }

    public function estGratuite(): bool
    {
        return $this->prix === 0;
    }

    public function prixFormate(): string
    {
        return $this->prix === 0 ? 'Gratuit' : number_format($this->prix, 0, ',', ' ').' F CFA';
    }
}
