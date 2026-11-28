<?php

namespace App\Events;

use App\Models\Fixture;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Déclenche une alerte automatique aux abonnés (voir App\Listeners\AlertesPush). */
class MatchCommence implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Fixture $match) {}
}
