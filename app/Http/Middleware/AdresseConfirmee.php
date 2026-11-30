<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace personnel, achats, paiements, contrôle : réservés aux comptes dont l'adresse e-mail est confirmée
 * par le code à 6 chiffres. Sinon, direction la page du code (on revient ensuite là où on allait).
 */
class AdresseConfirmee
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if ($u && ! $u->hasVerifiedEmail()) {
            // On garde la page d'origine (ex. l'offre de billet choisie avant l'inscription) si elle existe déjà
            if ($request->isMethod('GET') && ! $request->expectsJson() && ! session()->has('url.intended')) {
                session()->put('url.intended', $request->fullUrl());
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'Confirmez votre adresse e-mail avec le code reçu.'], 403)
                : redirect()->route('email.code');
        }

        return $next($request);
    }
}
