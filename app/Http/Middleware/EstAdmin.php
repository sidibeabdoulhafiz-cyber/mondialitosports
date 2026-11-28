<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve le back-office aux comptes administrateurs.
 * Un visiteur connecté sans ce rôle reçoit une erreur 403 (il ne voit jamais l'admin).
 */
class EstAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->estAdmin(), 403, 'Accès réservé à l’administration Mondialito.');

        return $next($request);
    }
}
