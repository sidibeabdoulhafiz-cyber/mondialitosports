<?php

namespace App\Models;

use App\Contracts\Payable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Voix d'un compte pour un candidat. Une voix payante n'est comptée qu'après validation du paiement par l'administration. */
class VoteParticipation extends Model implements Payable
{
    protected $guarded = ['*'];

    protected $casts = ['voix' => 'integer'];

    public function vote(): BelongsTo
    {
        return $this->belongsTo(Vote::class);
    }

    public function candidat(): BelongsTo
    {
        return $this->belongsTo(VoteCandidat::class, 'vote_candidat_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paiements(): MorphMany
    {
        return $this->morphMany(Paiement::class, 'payable');
    }

    public function libellePaiement(): string
    {
        return $this->voix.' voix pour '.$this->candidat?->nom.' · '.$this->vote?->titre;
    }

    public function apresPaiementValide(Paiement $paiement): void
    {
        if ($this->statut === 'en_attente') {
            $this->forceFill(['statut' => 'comptee'])->save();
        }
    }

    public function motifNonAnnulable(): ?string
    {
        $v = static::whereKey($this->id)->first() ?? $this;

        return $v->statut === 'en_attente' ? null : 'Ces voix sont déjà comptées.';
    }

    /** Voix payantes abandonnées : elles ne comptent jamais. */
    public function apresAnnulation(Paiement $paiement): void
    {
        if ($this->statut === 'en_attente') {
            $this->forceFill(['statut' => 'annulee'])->save();
        }
    }
}
