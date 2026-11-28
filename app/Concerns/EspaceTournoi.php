<?php

namespace App\Concerns;

use App\Models\Tournoi;

/** Pages de l'espace d'un tournoi : le tournoi vient de l'adresse (/tournois/{slug}/…). */
trait EspaceTournoi
{
    public Tournoi $tournoi;

    protected function ouvrirTournoi(Tournoi $tournoi): void
    {
        // Les brouillons ne sont visibles que par l'administration.
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoi = $tournoi;
    }
}
