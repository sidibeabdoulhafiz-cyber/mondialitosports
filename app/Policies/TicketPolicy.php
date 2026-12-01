<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

/** Un billet n'est visible que par son acheteur. */
class TicketPolicy
{
    public function voir(User $u, Ticket $t): bool
    {
        return (int) $t->commande?->user_id === (int) $u->id;
    }
}
