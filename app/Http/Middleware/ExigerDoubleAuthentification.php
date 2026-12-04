<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Back-office : la double authentification (code de l'application d'authentification) est obligatoire pour les
 * administrateurs. Sans elle, l'administrateur est envoyé sur « Sécurité » pour l'activer, puis revient.
 * Désactivable en cas d'urgence : ADMIN_2FA_OBLIGATOIRE=false dans le .env du serveur.
 */
class ExigerDoubleAuthentification
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if (config('mondialito.admin_2fa_obligatoire') && $u && ! $u->two_factor_confirmed_at) {
            session()->put('url.intended', $request->fullUrl());

            // Gardé jusqu'à l'affichage (la confirmation du mot de passe s'intercale avant la page Sécurité)
            session()->put('avertissement_2fa',
                'Pour protéger le back-office, la double authentification est obligatoire pour les administrateurs. Activez-la ci-dessous (2 minutes avec une application comme Google Authenticator), puis retournez à l’administration.');

            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
