<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate;

/**
 * Accès au back-office : connexion par la page du site (Fortify), e-mail vérifié, rôle administrateur.
 * Les autres comptes reçoivent un refus (403).
 */
class AuthentifierAdmin extends Authenticate
{
    protected function redirectTo($request): ?string
    {
        return route('login');
    }
}
