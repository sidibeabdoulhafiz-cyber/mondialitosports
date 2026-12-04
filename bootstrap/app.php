<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EstAdmin::class,
        ]);
        // Hébergement mutualisé (LWS) : faire confiance au proxy pour détecter le HTTPS.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [\App\Http\Middleware\EnTetesSecurite::class, \App\Http\Middleware\LimiteFormulairesSensibles::class]);
        // Renouvellement d'abonnement envoyé par le service worker (pas de jeton CSRF possible) :
        // il faut connaître l'ancienne adresse secrète de l'abonnement, sinon rien ne se passe.
        $middleware->validateCsrfTokens(except: ['notifications/renouveler', 'webhooks/saspay']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
