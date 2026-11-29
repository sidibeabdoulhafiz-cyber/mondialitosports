<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LogoutResponse;

/**
 * Après la déconnexion : retour à la page d'où l'on vient (« retour », par exemple la page du tournoi),
 * si elle est sur ce site et publique ; sinon l'accueil.
 */
class DeconnexionReussie implements LogoutResponse
{
    public function toResponse($request)
    {
        $retour = (string) $request->input('retour', '');
        $chemin = (string) parse_url($retour, PHP_URL_PATH);
        $ok = $retour !== '' && parse_url($retour, PHP_URL_HOST) === $request->getHost()
            && ! preg_match('#^/(mon-espace|admin|paiement|mes-billets|controle|dashboard)#', $chemin);

        return $request->wantsJson() ? response()->noContent() : redirect($ok ? $retour : '/');
    }
}
