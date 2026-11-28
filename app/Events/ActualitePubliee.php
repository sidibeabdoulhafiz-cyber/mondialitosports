<?php

namespace App\Events;

use App\Models\Actualite;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Déclenche une alerte automatique aux abonnés (voir App\Listeners\AlertesPush). */
class ActualitePubliee implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Actualite $actualite) {}
}
