<?php

namespace App\Console\Commands;

use App\Events\ActualitePubliee;
use App\Models\Actualite;
use Illuminate\Console\Command;

/**
 * php artisan push:articles-programmes (toutes les 5 minutes, via la tâche planifiée)
 * Envoie l'alerte des articles dont l'heure de publication programmée vient d'arriver.
 * Un article déjà annoncé ne l'est jamais deux fois.
 */
class AlerterArticlesProgrammes extends Command
{
    protected $signature = 'push:articles-programmes';

    protected $description = 'Alerte les abonnés des articles programmés qui viennent de paraître';

    public function handle(): int
    {
        $n = 0;
        Actualite::publiees()->where('published_at', '>=', now()->subDay())->each(function (Actualite $a) use (&$n) {
            ActualitePubliee::dispatch($a);
            $n++;
        });
        $this->info($n.' article(s) vérifié(s).');

        return self::SUCCESS;
    }
}
