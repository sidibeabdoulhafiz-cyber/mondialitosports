<?php

namespace App\Services\Push;

use App\Contracts\EnvoiPush;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;

/** Web Push standard signé avec les clés VAPID du site (bibliothèque minishlink/web-push). */
class EnvoiWebPush implements EnvoiPush
{
    public function estConfigure(): bool
    {
        return filled(config('mondialito.push.cle_publique')) && filled(config('mondialito.push.cle_privee'));
    }

    /**
     * Client d'envoi. Version 11 de minishlink/web-push : le 3e argument est un client HTTP (PSR-18),
     * plus un délai en secondes (passer « 20 » faisait échouer chaque envoi). Le délai est réglé sur le client.
     */
    public function creerWebPush(): WebPush
    {
        $client = new Psr18Client(HttpClient::create(['timeout' => 20]));
        // Sans les extensions PHP GMP ou BCMath, la bibliothèque émet un simple avis (« calculs plus lents ») que
        // Laravel transformerait en erreur : on l'ignore ici, l'envoi fonctionne quand même.
        set_error_handler(fn (int $type, string $message) => $type === E_USER_NOTICE && str_contains($message, 'GMP or BCMath'), E_USER_NOTICE);
        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('mondialito.push.contact'),
                    'publicKey' => config('mondialito.push.cle_publique'),
                    'privateKey' => config('mondialito.push.cle_privee'),
                ],
            ], ['TTL' => 86400, 'urgency' => 'normal'], $client);
        } finally {
            restore_error_handler();
        }
        $webPush->setReuseVAPIDHeaders(true);

        return $webPush;
    }

    public function envoyer(Collection $abonnements, array $chargeUtile): array
    {
        if (! $this->estConfigure() || $abonnements->isEmpty()) {
            return $abonnements->mapWithKeys(fn ($a) => [$a->id => 'echec'])->all();
        }

        $webPush = $this->creerWebPush();
        $options = array_intersect_key((array) ($chargeUtile['_options'] ?? []), array_flip(['TTL', 'urgency', 'topic']));
        unset($chargeUtile['_options']);

        $json = json_encode($chargeUtile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $parEndpoint = [];
        foreach ($abonnements as $a) {
            $parEndpoint[$a->endpoint] = $a->id;
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $a->endpoint,
                'publicKey' => $a->cle_p256dh,
                'authToken' => $a->cle_auth,
                'contentEncoding' => $a->encodage ?: 'aes128gcm',
            ]), $json, $options);
        }

        $resultats = [];
        foreach ($webPush->flush(100) as $rapport) {
            $id = $parEndpoint[$rapport->getEndpoint()] ?? null;
            if ($id === null) {
                continue;
            }
            if ($rapport->isSuccess()) {
                $resultats[$id] = 'ok';
            } elseif ($rapport->isSubscriptionExpired()) {
                $resultats[$id] = 'expire';
            } else {
                $resultats[$id] = 'echec';
                Log::warning('Web Push : envoi refusé', ['abonnement' => $id, 'raison' => $rapport->getReason()]);
            }
        }

        return $resultats;
    }
}
