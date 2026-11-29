<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse;

/**
 * Après l'inscription, le compte est déjà connecté (Fortify) : il saisit le code reçu par e-mail,
 * puis revient à la page d'où il venait (billets, vote, inscription d'équipe…) avec un message de bienvenue.
 */
class InscriptionReussie implements RegisterResponse
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json(['connecte' => true], 201);
        }

        // Compte créé et connecté : dernière étape, le code reçu par e-mail. La page d'origine est gardée pour après.
        return redirect()->route('email.code');
    }
}
