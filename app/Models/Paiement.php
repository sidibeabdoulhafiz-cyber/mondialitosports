<?php

namespace App\Models;

use App\Enums\StatutPaiement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Paiement extends Model
{
    /** Rien n'est « fillable » côté client : les statuts ne changent que par PaiementService. */
    protected $guarded = ['*'];

    protected $casts = [
        'statut' => StatutPaiement::class,
        'soumis_at' => 'datetime',
        'verifie_at' => 'datetime',
        'paye_at' => 'datetime',
        'lecture_auto' => 'array',
    ];

    /** Infos du reçu que le client peut fournir ; celles lues sur la capture sont verrouillées. */
    public const CHAMPS_RECU = [
        'transaction_id' => 'Numéro de transaction',
        'paye_at' => 'Date et heure du paiement',
        'telephone' => 'Numéro sur le reçu',
        'montant' => 'Montant',
    ];

    public const OBJETS = ['inscription' => 'Inscription', 'ticket' => 'Billetterie', 'vote' => 'Vote', 'licence' => 'Licences'];

    public static function nouvelleReference(): string
    {
        do {
            $ref = 'MS-'.strtoupper(Str::random(6));
            $ref = strtr($ref, ['0' => '7', 'O' => 'P', 'I' => 'K', '1' => '9', 'L' => 'M']); // lisible au téléphone
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifie_par');
    }

    /** Libellé de l'achat, même s'il a été retiré après annulation (inscription d'équipe). */
    public function libelle(): string
    {
        return $this->payable?->libellePaiement() ?? ((self::OBJETS[$this->objet] ?? 'Achat').' annulé'.($this->objet === 'inscription' ? 'e' : ''));
    }

    /**
     * Tout ce qui doit être vrai pour que le client puisse annuler. Sert à afficher le bouton
     * ET à accepter l'annulation (revérifié sous verrou dans PaiementService::annulerParClient).
     * Retourne la raison du refus, ou null si l'annulation est possible.
     */
    public function motifNonAnnulable(?User $user = null): ?string
    {
        $user ??= auth()->user();
        $autreEnCours = $this->payable_id && static::where('payable_type', $this->payable_type)->where('payable_id', $this->payable_id)
            ->whereKeyNot($this->getKey())->whereIn('statut', [StatutPaiement::EnVerification, StatutPaiement::Valide])->exists();

        return match (true) {
            ! $user || $this->user_id !== $user->id => 'Ce paiement ne vous appartient pas.',
            $this->statut === StatutPaiement::Annule => 'Cet achat est déjà annulé.',
            $this->statut === StatutPaiement::Valide => 'Ce paiement est validé : contactez Mondialito Sports pour un remboursement.',
            $this->statut === StatutPaiement::EnVerification => 'Votre justificatif est en cours de vérification : contactez Mondialito Sports pour annuler.',
            $this->statut === StatutPaiement::EnAttente && $this->capture_path !== null => 'Un justificatif a déjà été envoyé pour ce paiement.',
            $autreEnCours => 'Un autre paiement de cet achat est en vérification ou validé.',
            ! $this->payable => null,       // achat déjà retiré : seul le paiement est fermé
            default => $this->payable->motifNonAnnulable(),
        };
    }

    public function peutEtreAnnuleParClient(?User $user = null): bool
    {
        return $this->motifNonAnnulable($user) === null;
    }

    public function peutRecevoirJustificatif(): bool
    {
        return in_array($this->statut, [StatutPaiement::EnAttente, StatutPaiement::Refuse], true);
    }

    /** Page d'où vient le client, pour le bouton « Retour » de la page de paiement. */
    public function pagePrecedente(): string
    {
        $p = $this->payable;

        return match (true) {
            $p instanceof CommandeBillet && $p->offre => route('billetterie.offre', $p->offre),
            $p instanceof Equipe && $p->tournoi => route('tournois.inscription', $p->tournoi),
            $p instanceof CommandeLicence && $p->tournoi => route('tournois.licences', $p->tournoi),
            $p instanceof VoteParticipation && $p->vote => route('votes.show', $p->vote),
            default => route('compte'),
        };
    }

    public function montantFormate(?int $m = null): string
    {
        return number_format($m ?? $this->montant_attendu, 0, ',', ' ').' F CFA';
    }
}
