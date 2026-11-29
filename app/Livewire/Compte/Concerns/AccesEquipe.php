<?php

namespace App\Livewire\Compte\Concerns;

use App\Models\Equipe;
use App\Services\EffectifService;

/**
 * Pages de gestion d'une équipe (espace président).
 * - Président validé de l'équipe, ou administrateur : accès.
 * - Ancien président (son rôle a été retiré par l'administration) : pas de page d'erreur,
 *   retour à Mon espace avec une explication, y compris s'il clique sur un bouton d'une page déjà ouverte.
 * - Toute autre personne : refusé (403).
 */
trait AccesEquipe
{
    protected function peutGererCetteEquipe(): bool
    {
        return app(EffectifService::class)->peutGerer(auth()->user(), $this->equipe);
    }

    /** À appeler dans mount() et au début de chaque action. Retourne false (et redirige) si l'accès est perdu. */
    protected function garde(?Equipe $equipe = null): bool
    {
        $equipe ??= $this->equipe;
        $u = auth()->user();
        if ($u && app(EffectifService::class)->peutGerer($u, $equipe)) {
            return true;
        }
        if ($u && (int) $equipe->president_id === (int) $u->id) {
            session()->flash('avertissement', 'Votre rôle de président d’équipe a été retiré : vous ne pouvez plus gérer « '.$equipe->nom.' ». Contactez Mondialito Sports si c’est une erreur.');
            $this->redirectRoute('compte', navigate: true);

            return false;
        }
        abort(403);
    }
}
