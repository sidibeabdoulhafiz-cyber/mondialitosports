<?php

namespace App\Policies;

use App\Models\Fixture;
use App\Models\User;
use App\Services\FeuilleMatchService;

/** Tenir la feuille d'un match : l'administration ou le gestionnaire de match attitré. */
class FixturePolicy
{
    public function gerer(User $u, Fixture $f): bool
    {
        return app(FeuilleMatchService::class)->peutGerer($u, $f);
    }
}
