<?php

namespace App\Events;

use App\Models\Carton;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Alerte aux personnes qui suivent le tournoi (voir App\Listeners\AlertesPush). */
class CartonDonne implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Carton $carton) {}
}
