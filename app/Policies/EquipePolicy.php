<?php

namespace App\Policies;

use App\Models\Equipe;
use App\Models\User;
use App\Services\EffectifService;

/** Gérer une équipe (effectif, licences, règles) : l'administration ou son président en fonction. */
class EquipePolicy
{
    public function gerer(User $u, Equipe $equipe): bool
    {
        return app(EffectifService::class)->peutGerer($u, $equipe);
    }
}
