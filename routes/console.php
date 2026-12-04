<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Alertes des articles à publication programmée (nécessite la tâche cron « php artisan schedule:run » chaque minute)
\Illuminate\Support\Facades\Schedule::command('push:articles-programmes')->everyFiveMinutes()->withoutOverlapping();
// Paiements SasPay en attente : vérification régulière (au cas où une notification se perd)
\Illuminate\Support\Facades\Schedule::call(function (): void {
    if (\App\Services\SasPay::estConfigure()) {
        app(\App\Services\SasPay::class)->verifierEnAttente();
    }
})
    ->everyFiveMinutes()->name('saspay-verifier')->withoutOverlapping();
// Rappel du tirage au sort la veille (J-1) aux présidents d'équipe
\Illuminate\Support\Facades\Schedule::command('tirage:rappels')->hourly()->withoutOverlapping();

// Sauvegardes : base chaque nuit, fichiers chaque dimanche (back-office > Réglages > Sauvegardes)
Artisan::command('sauvegarde:faire {--fichiers : sauvegarder aussi les photos et documents}', function () {
    $s = app(\App\Services\Sauvegarde::class);
    $nom = $s->base();
    $this->info($nom.' : '.$s->verifier($nom)['message']);
    if ($this->option('fichiers')) {
        $this->info(($s->fichiers() ?? 'extension ZIP absente').'');
    }
})->purpose('Sauvegarde la base (et les fichiers avec --fichiers)');
\Illuminate\Support\Facades\Schedule::command('sauvegarde:faire')->dailyAt('03:17')->withoutOverlapping()->name('sauvegarde-base');
\Illuminate\Support\Facades\Schedule::command('sauvegarde:faire --fichiers')->weeklyOn(0, '03:47')->withoutOverlapping()->name('sauvegarde-fichiers');
