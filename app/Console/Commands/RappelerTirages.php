<?php

namespace App\Console\Commands;

use App\Services\RappelTirage;
use Illuminate\Console\Command;

/** Envoie le rappel du tirage au sort la veille (J-1), pour les tournois qui l'ont activé. */
class RappelerTirages extends Command
{
    protected $signature = 'tirage:rappels';

    protected $description = 'Rappel par e-mail du tirage au sort, la veille, aux présidents d’équipe';

    public function handle(RappelTirage $rappels): int
    {
        $n = $rappels->envoyerLesRappelsDuJour();
        $this->info($n.' rappel(s) envoyé(s).');

        return self::SUCCESS;
    }
}
