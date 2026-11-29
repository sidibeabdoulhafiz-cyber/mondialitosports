<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse;

/**
 * Après l'inscription, le compte est déjà connecté (Fortify) : on renvoie vers la page d'où venait la personne
 * (une offre de billets, un vote, l'inscription d'une équipe…), sinon vers « Mon espace ».
 */
class InscriptionReussie implements RegisterResponse
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json(['connecte' => true], 201);
        }

        return redirect()->intended(route('compte'))
            ->with('succes', 'Bienvenue '.\Illuminate\Support\Str::of($request->user()?->name)->before(' ').' ! Votre compte est prêt. Un lien de confirmation vous attend dans votre boîte e-mail.');
    }
}
