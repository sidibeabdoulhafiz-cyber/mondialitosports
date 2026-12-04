<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limite les envois des formulaires sensibles que Fortify ne limite pas lui-même : mot de passe oublié,
 * nouveau mot de passe, confirmation du mot de passe, double authentification, création de compte.
 * Évite les essais de mots de passe en rafale et l'envoi massif d'e-mails à une adresse.
 */
class LimiteFormulairesSensibles
{
    /** Chemin => [essais, secondes] par adresse IP. */
    private const REGLES = [
        'forgot-password' => [5, 600],
        'reset-password' => [10, 600],
        'user/confirm-password' => [8, 300],
        'user/two-factor-authentication' => [10, 300],
        'user/confirmed-two-factor-authentication' => [10, 300],
        'user/two-factor-recovery-codes' => [10, 300],
        'register' => [10, 3600],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $regle = $request->isMethod('GET') || $request->isMethod('HEAD') ? null : (self::REGLES[trim($request->path(), '/')] ?? null);
        if (! $regle) {
            return $next($request);
        }
        [$max, $duree] = $regle;
        $cle = 'formulaire:'.$request->path().':'.$request->ip();
        if (RateLimiter::tooManyAttempts($cle, $max)) {
            $attente = (int) ceil(RateLimiter::availableIn($cle) / 60);

            return back()->withErrors(['email' => 'Trop d’essais. Réessayez dans '.$attente.' minute'.($attente > 1 ? 's' : '').'.', 'password' => 'Trop d’essais. Réessayez dans '.$attente.' minute'.($attente > 1 ? 's' : '').'.'])
                ->setStatusCode(302);
        }
        RateLimiter::hit($cle, $duree);

        return $next($request);
    }
}
