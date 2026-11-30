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
        return Http::baseUrl(self::urlApi())->withToken((string) config('mondialito.saspay.cle'))->acceptJson()->asJson()->timeout(30)->retry(2, 500, throw: false);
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
        if ($p->checkout_url && $p->saspay_session_id && $p->statut === StatutPaiement::EnAttente) {
            return $p->checkout_url;
        }
        $u = $p->user;
        $corps = array_filter([
            'amount' => number_format((int) $p->montant_attendu, 2, '.', ''),
            'currency' => 'XOF',
            'country' => config('mondialito.saspay.pays'),
            'description' => Str::limit($p->libelle().' · '.$p->reference, 120, ''),
            'customer_email' => $u?->email ?: config('mondialito.email'),
            'customer_name' => $u?->name ?: 'Client Mondialito',
            'customer_phone' => $u?->telephone ?? null,
            'return_url' => route('paiements.retour', $p),
            'metadata' => ['reference' => $p->reference, 'paiement_id' => $p->id],
            'fee_charge_mode' => config('mondialito.saspay.frais') ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        $r = $this->http()->post('/checkout-sessions/', $corps);
        $d = $this->donnees($r);
        if (! $r->successful() || blank($d['checkout_url'] ?? null) || blank($d['id'] ?? null)) {
            Log::warning('SasPay : création de la page de paiement impossible', ['statut' => $r->status(), 'reponse' => Str::limit($r->body(), 500)]);
            throw new RuntimeException($r->json('error.message') ?: 'Le paiement en ligne ne répond pas pour le moment. Réessayez dans un instant.');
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
        $statut = strtoupper((string) ($d['status'] ?? ''));
        if ($statut === 'PAID' && strtoupper((string) ($d['transaction_status'] ?? 'SUCCESS')) === 'SUCCESS') {
            $this->confirmer($p, (string) ($d['transaction_id'] ?? ''));
        }

        return $statut ?: null;
    }

    /** Paiement confirmé par SasPay : validé automatiquement (une seule fois), billets / licences / voix délivrés. */
    public function confirmer(Paiement $paiement, string $transactionId): Paiement
    {
        $p = DB::transaction(function () use ($paiement, $transactionId) {
            $p = Paiement::whereKey($paiement->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($p->statut, [StatutPaiement::EnAttente, StatutPaiement::Refuse], true)) {
                return $p;   // déjà traité (retour client et notification arrivent souvent ensemble)
            }
            $infos = $transactionId !== '' ? $this->transaction($transactionId) : [];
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
            ])->save();
            $p->payable?->apresPaiementValide($p);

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
        if (($evenement['event'] ?? '') !== 'transaction.success') {
            return;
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
