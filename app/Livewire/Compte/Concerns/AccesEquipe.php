<?php

namespace App\Livewire\Compte\Concerns;

use App\Models\Equipe;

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
        return (bool) auth()->user()?->can('gerer', $this->equipe);
    }

    /** À appeler dans mount() et au début de chaque action. Retourne false (et redirige) si l'accès est perdu. */
    protected function garde(?Equipe $equipe = null, bool $lecture = false): bool
    {
        $equipe ??= $this->equipe;
        $u = auth()->user();
        if ($u?->can('gerer', $equipe)) {
            // Tournoi fermé : la page reste consultable, toute modification est refusée avec une explication.
            if (! $lecture && $equipe->estVerrouillee() && ! $u->estAdmin()) {
                $this->dispatch('ms-annonce', message: \App\Services\EffectifService::messageVerrou($equipe));
                $this->addError('verrou', \App\Services\EffectifService::messageVerrou($equipe));

                return false;
            }

            return true;
        }
        if ($u && (int) $equipe->president_id === (int) $u->id) {
            session()->flash('avertissement', 'Votre rôle de président d’équipe a été retiré : vous ne pouvez plus gérer « '.$equipe->nom.' ». Contactez Mondialito Sports si c’est une erreur.');
            $this->redirectRoute('compte', navigate: true);

            return false;
        }
        abort(403);
    }

    public string $motifDeverrouillage = '';

    /** Tournoi fermé : demande de modification exceptionnelle, étudiée par l'équipe de modération. */
    public function demanderDeverrouillage(): void
    {
        if (! $this->garde(lecture: true)) {
            return;
        }
        $this->resetErrorBag('motifDeverrouillage');
        app(\App\Services\EffectifService::class)->demanderDeverrouillage(auth()->user(), $this->equipe, $this->motifDeverrouillage);
        $this->motifDeverrouillage = '';
        $this->equipe->refresh();
        session()->flash('succes', 'Demande envoyée : l’équipe de modération l’étudie et vous répondra ici.');
    }
}
