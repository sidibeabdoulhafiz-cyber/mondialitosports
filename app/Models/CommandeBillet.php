<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\StatutPaiement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Commande de billets d'un client. Les billets (QR codes) ne sont créés qu'une fois le paiement validé par l'administration. */
class CommandeBillet extends Model implements Payable
{
    protected $table = 'commandes_billets';

    /** Statut, montant et quantité ne viennent jamais d'un formulaire client. */
    protected $guarded = ['*'];

    protected $casts = ['quantite' => 'integer', 'montant' => 'integer'];

    public function offre(): BelongsTo
    {
        return $this->belongsTo(OffreBillet::class, 'offre_billet_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function paiements(): MorphMany
    {
        return $this->morphMany(Paiement::class, 'payable');
    }

    /** Commandes qui bloquent des places dans le quota. */
    public function scopeReservantes(Builder $q): Builder
    {
        return $q->where(fn ($q) => $q->where('statut', 'payee')
            ->orWhere(fn ($q) => $q->where('statut', 'en_attente')->where(fn ($q) => $q
                ->where('created_at', '>', now()->subDay())
                ->orWhereHas('paiements', fn ($p) => $p->where('statut', StatutPaiement::EnVerification)))));
    }

    public function libellePaiement(): string
    {
        $o = $this->offre;

        return $this->quantite.' billet'.($this->quantite > 1 ? 's' : '').' « '.$o?->libelle.' » · '.($o?->tournoi?->nom ?? 'Mondialito Sports');
    }

    public function apresPaiementValide(Paiement $paiement): void
    {
        $this->emettreBillets();
    }

    /** Crée les billets (une seule fois). Appelé après validation du paiement, ou directement pour une entrée gratuite. */
    public function emettreBillets(): void
    {
        DB::transaction(function () {
            $c = static::whereKey($this->id)->lockForUpdate()->first();
            if ($c->statut === 'payee') {
                return;
            }
            for ($i = 0; $i < $c->quantite; $i++) {
                Ticket::create([
                    'commande_billet_id' => $c->id,
                    'offre_billet_id' => $c->offre_billet_id,
                    'numero' => Ticket::nouveauNumero(),
                    'code' => Str::random(40),
                    'titulaire' => $c->titulaire,
                ]);
            }
            $c->forceFill(['statut' => 'payee'])->save();
        });
        $this->refresh();
    }
}
