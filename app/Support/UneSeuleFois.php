<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Protection serveur contre le double clic et les envois simultanés : tant qu'une action
 * identifiée par $cle est en cours, une seconde demande identique est refusée (renvoie false ;
 * sinon renvoie true, l'action ayant été exécutée).
 * Le verrou expire de lui-même après $secondes, même si le traitement plante.
 */
final class UneSeuleFois
{
    public static function executer(string $cle, Closure $action, int $secondes = 20): bool
    {
        $verrou = Cache::lock('une-seule-fois:'.$cle, $secondes);
        if (! $verrou->get()) {
            return false;
        }
        try {
            $action();

            return true;
        } finally {
            $verrou->release();
        }
    }
}
