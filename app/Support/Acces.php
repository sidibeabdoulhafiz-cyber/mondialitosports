<?php

namespace App\Support;

/** Ce que chaque rôle voit sur le site. */
class Acces
{
    /**
     * Liens « Inscrire une équipe » : réservés aux présidents d'équipe validés et aux administrateurs.
     * Un spectateur connecté ne les voit pas. Un visiteur non connecté les voit (il peut être président) :
     * la page d'inscription lui demande de se connecter, puis vérifie son rôle.
     */
    public static function voitInscription(): bool
    {
        $u = auth()->user();

        return ! $u || $u->peutGererEquipe();
    }
}
