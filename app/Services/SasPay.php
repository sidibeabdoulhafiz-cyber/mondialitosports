<?php

namespace App\Services;

use App\Enums\StatutPaiement;
use App\Models\Paiement;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Paiement en ligne avec SasPay (https://docs.saspay.me) : page de paiement hébergée (Wave, Orange Money, MTN, Moov, carte).
 *
 * 1. creerSession() : SasPay renvoie une adresse de paiement, le client y est envoyé.
 * 2. Après paiement : retour sur le site (return_url), notification signée (webhook) et vérification régulière.
 *    Chaque fois, on redemande le statut à SasPay : le paiement n'est validé que si SasPay répond PAID / SUCCESS.
 * La clé secrète ne quitte jamais le serveur.
 */
class SasPay
{
    public static function estConfigure(): bool
    {
        return filled(config('mondialito.saspay.cle'));
    }

    public static function estTest(): bool
    {
        return str_starts_with((string) config('mondialito.saspay.cle'), 'sk_test_');
    }

    public static function urlApi(): string
    {
        return self::estTest() ? 'https://sandbox-api.saspay.me/api/v1' : 'https://api.saspay.me/api/v1';
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::urlApi())->withToken((string) config('mondialito.saspay.cle'))->acceptJson()->asJson()->timeout(30)
            // On ne relance que les coupures réseau : jamais une erreur 401, 403, 422 ou 429
            ->retry(2, 500, fn ($e) => $e instanceof \Illuminate\Http\Client\ConnectionException, throw: false);
    }

    /** Données utiles d'une réponse SasPay (elles sont parfois dans « data »). */
    private function donnees(\Illuminate\Http\Client\Response $r): array
    {
        $j = $r->json() ?? [];

        return is_array($j['data'] ?? null) ? $j['data'] : $j;
    }

    /** Crée (ou reprend) la page de paiement SasPay d'un paiement et renvoie son adresse. */
    public function creerSession(Paiement $p): string
    {
        // Page déjà créée : on la reprend si elle attend encore un paiement ; sinon (expirée, échouée) on en crée une neuve
        if ($p->checkout_url && $p->saspay_session_id && $p->statut === StatutPaiement::EnAttente) {
            $statut = $this->verifier($p);
            $p->refresh();
            if ($p->statut !== StatutPaiement::EnAttente) {
                throw new RuntimeException('Ce paiement est déjà confirmé.');
            }
            if ($p->checkout_url && in_array($statut, ['PENDING', null], true)) {
                return $p->checkout_url;
            }
        }
        $u = $p->user;
        $corps = array_filter([
            'amount' => \App\Support\PrixPaiement::montantClient((int) $p->montant_attendu),   // = prix affiché
            'currency' => 'XOF',
            'country' => config('mondialito.saspay.pays'),
            'description' => Str::limit($p->libelle().' · '.$p->reference, 120, ''),
            'customer_email' => $u?->email ?: config('mondialito.email'),
            'customer_name' => $u?->name ?: 'Client Mondialito',
            'customer_phone' => $u?->telephone ?? null,
            'return_url' => route('paiements.retour', $p),
            'metadata' => ['reference' => $p->reference, 'paiement_id' => $p->id],
            'fee_charge_mode' => \App\Support\PrixPaiement::MODE_FRAIS,   // frais jamais ajoutés au client
        ], fn ($v) => $v !== null && $v !== '');

        $r = $this->http()->post('/checkout-sessions/', $corps);
        $d = $this->donnees($r);
        if (! $r->successful() || blank($d['checkout_url'] ?? null) || blank($d['id'] ?? null)) {
            $code = $r->status();
            // 401 / 403 : clé invalide, compte suspendu… problème de réglage, pas du client : on prévient l'équipe dans le journal
            Log::{in_array($code, [401, 403], true) ? 'critical' : 'warning'}('SasPay : création de la page de paiement impossible',
                ['statut' => $code, 'code' => $r->json('error.code'), 'message' => $r->json('error.message')]);
            throw new RuntimeException(match (true) {
                in_array($code, [401, 403], true) => 'Le paiement en ligne est momentanément indisponible. L’équipe Mondialito est prévenue.',
                $code === 429 => 'Beaucoup de paiements en même temps : réessayez dans une minute.',
                $code === 422 && is_string($r->json('error.message')) => $r->json('error.message'),
                default => 'Le paiement en ligne ne répond pas pour le moment. Réessayez dans un instant.',
            });
        }
        $p->forceFill([
            'fournisseur' => 'saspay',
            'saspay_session_id' => $d['id'],
            'checkout_url' => $d['checkout_url'],
        ])->save();

        return $d['checkout_url'];
    }

    /**
     * Redemande à SasPay le statut de la page de paiement ; valide le paiement s'il est payé.
     * Retourne le statut SasPay de la session (PENDING, PAID…) ou null si inconnu.
     */
    public function verifier(Paiement $p): ?string
    {
        if (! $p->saspay_session_id || ! self::estConfigure()) {
            return null;
        }
        $r = $this->http()->get('/checkout-sessions/'.$p->saspay_session_id.'/status/');
        if (! $r->successful()) {
            return null;
        }
        $d = $this->donnees($r);
        $statut = strtoupper((string) ($d['status'] ?? '')) ?: null;
        $transaction = (string) ($d['transaction_id'] ?? '');

        if ($statut === 'PAID' && $transaction !== '') {
            // Preuve finale : la transaction elle-même doit être SUCCESS (GET /payments/{id}/verify/)
            $infos = $this->transaction($transaction);
            if (strtoupper((string) ($infos['status'] ?? '')) !== 'SUCCESS') {
                return 'PENDING';   // pas encore confirmé (ou vérification impossible) : on réessaiera
            }
            $this->confirmer($p, $transaction, $infos);

            return 'PAID';
        }
        // Page expirée, annulée ou paiement échoué : on l'oublie, le client pourra en ouvrir une neuve
        if (in_array($statut, ['EXPIRED', 'CANCELLED'], true) || strtoupper((string) ($d['transaction_status'] ?? '')) === 'FAILED') {
            $p->forceFill(['saspay_session_id' => null, 'checkout_url' => null])->save();
        }

        return $statut;
    }

    /** Paiement confirmé par SasPay : validé automatiquement (une seule fois), billets / licences / voix délivrés. */
    public function confirmer(Paiement $paiement, string $transactionId, array $infos = []): Paiement
    {
        $p = DB::transaction(function () use ($paiement, $transactionId, $infos) {
            $p = Paiement::whereKey($paiement->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($p->statut, [StatutPaiement::EnAttente, StatutPaiement::Refuse], true)) {
                return $p;   // déjà traité (retour client et notification arrivent souvent ensemble)
            }
            $p->forceFill([
                'statut' => StatutPaiement::Valide,
                'fournisseur' => 'saspay',
                'saspay_transaction_id' => $transactionId ?: null,
                'transaction_id' => $transactionId ? Str::limit('SP_'.$transactionId, 64, '') : null,
                'montant_declare' => $p->montant_attendu,
                'montant_net' => isset($infos['net_amount']) ? (int) round((float) $infos['net_amount']) : null,
                'reseau' => is_string($infos['network'] ?? null) ? Str::limit($infos['network'], 40, '') : null,
                'paye_at' => now(),
                'verifie_at' => now(),
                'verifie_par' => null,   // confirmé par SasPay, pas par une personne
                'soumis_at' => now(),
                // Comptabilité : ce que le client a déboursé et ce qui revient à Mondialito (jamais « amount » seul)
                'lecture_auto' => ['saspay' => array_intersect_key($infos, array_flip(['id', 'reference', 'status', 'network', 'currency', 'requested_amount', 'debited_amount', 'charged', 'net_amount', 'client_fee', 'fee', 'fee_charge_mode']))],
            ])->save();
            $p->payable?->apresPaiementValide($p);

            // Contrôle de transparence : le client doit avoir payé exactement le prix affiché
            $ecart = \App\Support\PrixPaiement::ecartDebite((int) $p->montant_attendu, $infos);
            if ($ecart !== null && $ecart !== 0) {
                Log::critical('SasPay : le client n’a pas été débité du prix affiché', ['reference' => $p->reference, 'ecart' => $ecart]);
            }

            return $p;
        });

        if ($p->wasChanged('statut') && $p->user) {
            rescue(fn () => \Illuminate\Support\Facades\Mail::to($p->user)->send(new \App\Mail\PaiementTraite($p)), null, true);
        }

        return $p;
    }

    /** Détail d'une transaction (réseau, montant net). */
    private function transaction(string $id): array
    {
        $r = $this->http()->get('/payments/'.$id.'/verify/');

        return $r->successful() ? $this->donnees($r) : [];
    }

    /**
     * Notification SasPay (webhook) : signature HMAC-SHA256 de « horodatage.corps brut », 5 minutes de tolérance.
     */
    public static function signatureValide(string $corps, ?string $signature, ?string $horodatage): bool
    {
        $secret = (string) config('mondialito.saspay.secret_webhook');
        if ($secret === '' || ! $signature || ! ctype_digit((string) $horodatage) || abs(time() - (int) $horodatage) > 300) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $horodatage.'.'.$corps, $secret), strtolower($signature));
    }

    /**
     * Notification « transaction.success » : SasPay ne renvoie pas notre référence, on revérifie donc les pages
     * de paiement en attente (récentes) jusqu'à trouver celle de cette transaction.
     */
    public function traiterNotification(array $evenement): void
    {
        if (! in_array($evenement['event'] ?? '', ['transaction.success', 'transaction.failed'], true)) {
            return;   // webhook.test et autres : rien à faire
        }
        $this->verifierEnAttente(48);
    }

    /** Vérifie les paiements SasPay en attente (filet de sécurité, aussi lancé régulièrement). */
    public function verifierEnAttente(int $heures = 48): int
    {
        $n = 0;
        Paiement::where('fournisseur', 'saspay')->where('statut', StatutPaiement::EnAttente)->whereNotNull('saspay_session_id')
            ->where('updated_at', '>=', now()->subHours($heures))->orderByDesc('id')->limit(100)->get()
            ->each(function (Paiement $p) use (&$n) {
                if ($this->verifier($p) === 'PAID') {
                    $n++;
                }
            });

        return $n;
    }
}
