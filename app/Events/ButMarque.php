<?php

namespace App\Events;

use App\Models\But;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Alerte aux personnes qui suivent le tournoi (voir App\Listeners\AlertesPush). */
class ButMarque implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public But $but) {}
}
