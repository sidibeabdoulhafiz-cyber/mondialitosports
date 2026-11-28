<?php

namespace App\Contracts;

use App\Models\AbonnementPush;
use Illuminate\Support\Collection;

/**
 * Transport des notifications vers les navigateurs.
 * Aujourd'hui : Web Push standard (VAPID). Un transport Firebase (FCM) pourrait s'ajouter plus tard.
 */
interface EnvoiPush
{
    /**
     * @param  Collection<int, AbonnementPush>  $abonnements
     * @return array<int, string> résultat par id d'abonnement : « ok », « expire » (à supprimer) ou « echec »
     */
    public function envoyer(Collection $abonnements, array $chargeUtile): array;

    public function estConfigure(): bool;
}
