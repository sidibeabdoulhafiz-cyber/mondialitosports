<?php

namespace App\Console\Commands;

use App\Services\Carrieres;
use Illuminate\Console\Command;

/** Rattache aux clubs et aux carrières les équipes et joueurs qui ne le sont pas encore (sans doublon). */
class RattacherCarrieres extends Command
{
    protected $signature = 'carrieres:rattacher';

    protected $description = 'Rattache équipes et joueurs à leur club et à leur carrière';

    public function handle(Carrieres $c): int
    {
        $n = $c->rattacherTout();
        $this->info($n['clubs'].' équipe(s) et '.$n['joueurs'].' joueur(s) rattaché(s).');

        return self::SUCCESS;
    }
}
