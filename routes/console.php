<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Alertes des articles à publication programmée (nécessite la tâche cron « php artisan schedule:run » chaque minute)
\Illuminate\Support\Facades\Schedule::command('push:articles-programmes')->everyFiveMinutes()->withoutOverlapping();
