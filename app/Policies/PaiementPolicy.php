<?php

namespace App\Policies;

use App\Models\Paiement;
use App\Models\User;

/** Un paiement n'est visible que par la personne qui l'a lancé et par l'administration ; seule cette personne agit dessus. */
class PaiementPolicy
{
    public function voir(User $u, Paiement $p): bool
    {
        return (int) $p->user_id === (int) $u->id || $u->estAdmin();
    }

    public function agir(User $u, Paiement $p): bool
    {
        return (int) $p->user_id === (int) $u->id;
    }
}
