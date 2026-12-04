<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\StatutLicence;
use App\Enums\StatutPaiement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

/** Achat de licences par le président d'une équipe. Les licences ne sont créées qu'au paiement validé. */
class CommandeLicence extends Model implements Payable
{
    protected $table = 'commandes_licences';

    /** Montant, quantité et statut ne viennent jamais d'un formulaire client. */
    protected $guarded = ['*'];

    protected $casts = ['joueurs' => 'array', 'quantite' => 'integer', 'montant' => 'integer'];

    public function tournoi(): BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paiements(): MorphMany
    {
        return $this->morphMany(Paiement::class, 'payable');
    }

    /** Commandes encore ouvertes (paiement attendu ou en vérification) : leurs joueurs ne sont pas recommandables. */
    public function scopeOuvertes(Builder $q): Builder
    {
        return $q->where('statut', 'en_attente')
            ->whereHas('paiements', fn ($p) => $p->whereIn('statut', [StatutPaiement::EnAttente, StatutPaiement::EnVerification, StatutPaiement::Refuse]));
    }

    public function libellePaiement(): string
    {
        return $this->quantite.' licence'.($this->quantite > 1 ? 's' : '').(empty($this->joueurs) ? ' à attribuer' : '').' · '.($this->equipe?->nom ?? 'équipe').' ('.($this->tournoi?->nom ?? 'Mondialito Sports').')';
    }

    public function apresPaiementValide(Paiement $paiement): void
    {
        $this->emettreLicences();
    }

    /** Crée les licences payées (une seule fois, sans doublon si un joueur a déjà la sienne). */
    public function emettreLicences(): void
    {
        DB::transaction(function () {
            $c = static::whereKey($this->id)->lockForUpdate()->first();
            if ($c->statut === 'payee') {
                return;
            }
            $t = $c->tournoi;
            $deja = Licence::where('tournoi_id', $c->tournoi_id)->whereIn('joueur_id', $c->joueurs)->pluck('joueur_id')->all();
            $creees = collect();
            foreach (Joueur::whereIn('id', $c->joueurs)->where('equipe_id', $c->equipe_id)->get() as $j) {
                if (in_array($j->id, $deja, true)) {
                    continue;
                }
                $creees[] = Licence::create([
                    'joueur_id' => $j->id, 'equipe_id' => $c->equipe_id, 'tournoi_id' => $c->tournoi_id,
                    'est_gratuit' => false, 'statut' => StatutLicence::Active,
                    'numero_licence' => Licence::nouveauNumero($t?->date_debut?->year),
                    'expire_at' => $t?->date_fin?->endOfDay(),
                ]);
            }
            $c->forceFill(['statut' => 'payee'])->save();
            DB::afterCommit(fn () => \App\Mail\LicencesEmises::envoyer($c->user, $creees));
        });
        $this->refresh();
    }

    public function motifNonAnnulable(): ?string
    {
        $c = static::whereKey($this->id)->first() ?? $this;
        $dejaEmises = Licence::where('tournoi_id', $c->tournoi_id)->whereIn('joueur_id', (array) $c->joueurs)->where('est_gratuit', false)->exists();

        return match (true) {
            $c->statut === 'payee' => 'Ces licences sont déjà actives.',
            $c->statut !== 'en_attente' => 'Cette commande est déjà close.',
            $dejaEmises => 'Des licences de cette commande sont déjà actives.',
            default => null,
        };
    }

    /** Achat abandonné : les joueurs pourront être choisis dans une nouvelle commande. */
    public function apresAnnulation(Paiement $paiement): void
    {
        if ($this->statut === 'en_attente') {
            $this->forceFill(['statut' => 'annulee'])->save();
        }
    }
}
