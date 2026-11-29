<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité sur toutes les pages :
 * - le site ne peut pas être affiché dans le cadre d'un autre site (protection contre les faux boutons « Payer ») ;
 * - les adresses des pages (références de paiement) ne sont pas transmises aux autres sites ;
 * - la caméra n'est permise qu'au site lui-même (scanner des billets) ;
 * - les pages de paiement et du compte ne sont pas gardées en cache (ordinateur partagé, cybercafé).
 */
class EnTetesSecurite
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);

        $reponse->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $reponse->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=()');
        if ($request->isSecure()) {
            $reponse->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->is('paiement/*', 'mon-espace', 'mes-billets/*', 'controle', 'controle/*', 'justificatifs/*')) {
            $reponse->headers->set('Cache-Control', 'no-store, private');
        }

        return $reponse;
    }
}
