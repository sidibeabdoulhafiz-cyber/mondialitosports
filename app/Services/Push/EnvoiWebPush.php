<?php

namespace App\Services\Push;

use App\Contracts\EnvoiPush;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Web Push standard signé avec les clés VAPID du site (bibliothèque minishlink/web-push). */
class EnvoiWebPush implements EnvoiPush
{
    public function estConfigure(): bool
    {
        return filled(config('mondialito.push.cle_publique')) && filled(config('mondialito.push.cle_privee'));
    }

    public function envoyer(Collection $abonnements, array $chargeUtile): array
    {
        if (! $this->estConfigure() || $abonnements->isEmpty()) {
            return $abonnements->mapWithKeys(fn ($a) => [$a->id => 'echec'])->all();
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('mondialito.push.contact'),
                'publicKey' => config('mondialito.push.cle_publique'),
                'privateKey' => config('mondialito.push.cle_privee'),
            ],
        ], ['TTL' => 86400, 'urgency' => 'normal'], 20);
        $webPush->setReuseVAPIDHeaders(true);

        $json = json_encode($chargeUtile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $parEndpoint = [];
        foreach ($abonnements as $a) {
            $parEndpoint[$a->endpoint] = $a->id;
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $a->endpoint,
                'publicKey' => $a->cle_p256dh,
                'authToken' => $a->cle_auth,
                'contentEncoding' => $a->encodage ?: 'aes128gcm',
            ]), $json);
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
