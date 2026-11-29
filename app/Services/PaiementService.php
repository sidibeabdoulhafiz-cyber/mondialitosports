<?php

namespace App\Services;

use App\Contracts\Payable;
use App\Enums\StatutPaiement;
use App\Mail\PaiementTraite;
use App\Mail\JustificatifRecu;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Service de paiement commun (inscriptions, billets, votes payants).
 *
 * Règle de sécurité : un client ne peut JAMAIS valider son propre paiement. Il ne fait qu'envoyer
 * un justificatif ; seul un administrateur passe le paiement à « validé » (valider()).
 */
class PaiementService
{
    /** Crée (ou reprend) la demande de paiement d'un élément payable. */
    public function demander(Model&Payable $payable, string $objet, int $montant, ?User $user): Paiement
    {
        abort_unless(array_key_exists($objet, Paiement::OBJETS) && $montant > 0, 422);

        $existant = Paiement::where('payable_type', $payable->getMorphClass())
            ->where('payable_id', $payable->getKey())
            ->whereIn('statut', [StatutPaiement::EnAttente, StatutPaiement::EnVerification, StatutPaiement::Refuse, StatutPaiement::Valide])
            ->latest('id')->first();
        if ($existant) {
            return $existant;
        }

        $p = new Paiement;
        $p->forceFill([
            'reference' => Paiement::nouvelleReference(),
            'user_id' => $user?->id,
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'objet' => $objet,
            'montant_attendu' => $montant,
            'statut' => StatutPaiement::EnAttente,
        ])->save();

        return $p;
    }

    /**
     * Le client envoie la preuve de son paiement Wave.
     * Contrôles : limite d'envois, montant exact, n° de transaction jamais vu, capture jamais vue.
     */
    public function soumettreJustificatif(Paiement $paiement, int $montantDeclare, string $transactionId, UploadedFile $capture, ?string $telephone = null, ?\DateTimeInterface $payeAt = null, ?array $lecture = null): Paiement
    {
        $alertes = $this->verifierImage($capture);

        $cle = 'justificatif:'.($paiement->user_id ?? request()->ip());
        if (RateLimiter::tooManyAttempts($cle, 6)) {
            throw ValidationException::withMessages(['transaction_id' => 'Trop d’envois. Réessayez dans une minute.']);
        }
        RateLimiter::hit($cle, 60);

        $transactionId = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', $transactionId));
        $hash = hash_file('sha256', $capture->getRealPath());

        $resultat = DB::transaction(function () use ($paiement, $montantDeclare, $transactionId, $capture, $hash, $telephone, $payeAt, $lecture, &$alertes) {
            $p = Paiement::whereKey($paiement->getKey())->lockForUpdate()->firstOrFail();

            // Date du reçu éloignée de la commande : on n'empêche pas l'envoi, on le signale à l'administration.
            if ($payeAt && ($payeAt < $p->created_at->copy()->subHours(2) || $payeAt > now()->addHours(2))) {
                $alertes[] = 'Date du reçu ('.\Illuminate\Support\Carbon::instance($payeAt)->format('d/m/Y H:i')
                    .') éloignée de la commande ('.$p->created_at->format('d/m/Y H:i').').';
            }

            if (! $p->peutRecevoirJustificatif()) {
                throw ValidationException::withMessages(['transaction_id' => 'Ce paiement n’attend plus de justificatif.']);
            }
            if ($montantDeclare !== (int) $p->montant_attendu) {
                throw ValidationException::withMessages([
                    'montant_declare' => 'Le reçu indique '.$p->montantFormate($montantDeclare).' mais le montant à payer est de '
                        .$p->montantFormate().'. Payez le montant exact, puis envoyez le nouveau reçu.',
                ]);
            }
            if (Paiement::where('transaction_id', $transactionId)->whereKeyNot($p->id)->exists()) {
                throw ValidationException::withMessages(['transaction_id' => 'Ce numéro de transaction a déjà été utilisé.']);
            }
            if (Paiement::where('capture_hash', $hash)->whereKeyNot($p->id)->where('statut', '!=', StatutPaiement::Refuse)->exists()) {
                throw ValidationException::withMessages(['capture' => 'Cette capture a déjà été envoyée pour un autre paiement.']);
            }

            $p->forceFill([
                'montant_declare' => $montantDeclare,
                'transaction_id' => $transactionId,
                'telephone' => $telephone ? preg_replace('/[^\d+]/', '', $telephone) : null,
                'capture_path' => $capture->store('justificatifs', 'local'),   // jamais publique
                'capture_hash' => $hash,
                'paye_at' => $payeAt,
                'lecture_auto' => ($lecture ?? []) + ['alertes' => $alertes],
                'statut' => StatutPaiement::EnVerification,
                'motif_refus' => null,
                'soumis_at' => now(),
                'soumis_ip' => request()->ip(),
            ])->save();

            return $p;
        });

        $this->envoyer(fn () => Mail::to(config('mondialito.email'))->send(new JustificatifRecu($resultat)));

        return $resultat;
    }

    /**
     * La capture doit être une image lisible (un fichier renommé est refusé).
     * Une image très petite n'empêche pas l'envoi : elle est seulement signalée à l'administration.
     *
     * @return array<int, string> points à vérifier
     */
    private function verifierImage(UploadedFile $capture): array
    {
        $infos = @getimagesize($capture->getRealPath());
        if (! $infos || ! in_array($infos[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF, IMAGETYPE_BMP, IMAGETYPE_AVIF], true)) {
            throw ValidationException::withMessages(['capture' => 'Ce fichier n’est pas une image lisible. Refaites une capture d’écran du reçu.']);
        }

        return min($infos[0], $infos[1]) < 200 ? ['Capture très petite ('.$infos[0].' × '.$infos[1].' px).'] : [];
    }

    /**
     * Le client renonce à un achat qu'il n'a pas payé (en attente, ou justificatif refusé).
     * Impossible une fois le justificatif envoyé : l'argent est peut-être déjà parti, l'administration tranche.
     */
    public function annulerParClient(Paiement $paiement, User $user): Paiement
    {
        abort_unless($paiement->user_id === $user->id, 403);

        return DB::transaction(function () use ($paiement) {
            $p = Paiement::whereKey($paiement->getKey())->lockForUpdate()->firstOrFail();
            if (! $p->peutEtreAnnuleParClient()) {
                throw ValidationException::withMessages(['annulation' => $p->statut === StatutPaiement::EnVerification
                    ? 'Votre justificatif est en cours de vérification : contactez Mondialito Sports pour annuler.'
                    : 'Ce paiement ne peut plus être annulé.']);
            }
            $p->forceFill(['statut' => StatutPaiement::Annule, 'transaction_id' => null])->save();
            $p->payable?->apresAnnulation($p);

            return $p;
        });
    }

    /** Validation par un administrateur (tracée : qui, quand). */
    public function valider(Paiement $paiement, User $admin): Paiement
    {
        abort_unless($admin->estAdmin(), 403);

        $p = DB::transaction(function () use ($paiement, $admin) {
            $p = Paiement::whereKey($paiement->getKey())->lockForUpdate()->firstOrFail();
            if ($p->statut !== StatutPaiement::EnVerification) {
                throw ValidationException::withMessages(['paiement' => 'Ce paiement n’est pas en attente de vérification.']);
            }
            $p->forceFill(['statut' => StatutPaiement::Valide, 'verifie_par' => $admin->id, 'verifie_at' => now()])->save();
            $p->payable?->apresPaiementValide($p);

            return $p;
        });

        $this->envoyer(fn () => $p->user && Mail::to($p->user)->send(new PaiementTraite($p)));

        return $p;
    }

    public function refuser(Paiement $paiement, User $admin, string $motif): Paiement
    {
        abort_unless($admin->estAdmin(), 403);
        $motif = trim($motif);
        if (mb_strlen($motif) < 5) {
            throw ValidationException::withMessages(['motif' => 'Expliquez au client pourquoi le justificatif est refusé.']);
        }

        $p = DB::transaction(function () use ($paiement, $admin, $motif) {
            $p = Paiement::whereKey($paiement->getKey())->lockForUpdate()->firstOrFail();
            if ($p->statut !== StatutPaiement::EnVerification) {
                throw ValidationException::withMessages(['paiement' => 'Ce paiement n’est pas en attente de vérification.']);
            }
            // Le n° de transaction est libéré : le client pourra renvoyer un justificatif corrigé.
            $p->forceFill([
                'statut' => StatutPaiement::Refuse, 'motif_refus' => $motif,
                'transaction_id' => null, 'verifie_par' => $admin->id, 'verifie_at' => now(),
            ])->save();

            return $p;
        });

        $this->envoyer(fn () => $p->user && Mail::to($p->user)->send(new PaiementTraite($p)));

        return $p;
    }

    /** Un e-mail qui ne part pas ne doit jamais bloquer le paiement. */
    private function envoyer(callable $envoi): void
    {
        try {
            $envoi();
        } catch (\Throwable $e) {
            Log::warning('E-mail de paiement non envoyé : '.$e->getMessage());
        }
    }
}
