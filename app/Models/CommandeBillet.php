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

    protected $casts = ['quantite' => 'integer', 'montant' => 'integer', 'titulaires' => 'array'];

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
                    'titulaire' => ($c->titulaires[$i] ?? null) ?: $c->titulaire,   // un nom et un QR code par personne
                ]);
            }
            $c->forceFill(['statut' => 'payee'])->save();
            DB::afterCommit(fn () => $c->envoyerBillets());
        });
        $this->refresh();
    }

    /** Envoie à l'acheteur un e-mail avec un QR code par billet. Un e-mail qui ne part pas ne bloque rien. */
    public function envoyerBillets(): void
    {
        try {
            $this->loadMissing(['user', 'tickets', 'offre.tournoi']);
            if ($this->user?->email) {
                \Illuminate\Support\Facades\Mail::to($this->user)->send(new \App\Mail\BilletsEmis($this));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Billets non envoyés par e-mail (commande '.$this->id.') : '.$e->getMessage());
        }
    }

    public function motifNonAnnulable(): ?string
    {
        $c = static::whereKey($this->id)->first() ?? $this;

        return match (true) {
            $c->statut === 'payee' => 'Ces billets sont déjà émis.',
            $c->statut !== 'en_attente' => 'Cette commande est déjà close.',
            $c->tickets()->exists() => 'Des billets ont déjà été émis pour cette commande.',
            default => null,
        };
    }

    /** Achat abandonné : les places bloquées redeviennent disponibles. */
    public function apresAnnulation(Paiement $paiement): void
    {
        if ($this->statut === 'en_attente') {
            $this->forceFill(['statut' => 'annulee'])->save();
        }
    }
}
