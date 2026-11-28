<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        \App\Support\OpensslWindows::configurer();   // clés des notifications sous WAMP (Windows)

        // Notifications : Web Push standard (VAPID). Remplaçable par un transport Firebase plus tard.
        $this->app->bind(\App\Contracts\EnvoiPush::class, \App\Services\Push\EnvoiWebPush::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Adresse d'expédition invalide dans le .env (ex. « smtp-relay.brevo.com ») : au lieu d'une erreur 500
        // à l'inscription, on expédie depuis l'adresse de contact du site et on le signale dans le journal.
        if (! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            \Illuminate\Support\Facades\Log::warning('MAIL_FROM_ADDRESS invalide dans le .env : '.config('mail.from.address').'. Adresse de contact utilisée à la place.');
            config(['mail.from.address' => config('mondialito.email')]);
        }

        // Envoi des e-mails par l'API de Brevo (MAIL_MAILER=brevo ou failover)
        \Illuminate\Support\Facades\Mail::extend('brevo', fn (array $config) => (new \Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory(null, \Symfony\Component\HttpClient\HttpClient::create(['timeout' => 15])))
            ->create(new \Symfony\Component\Mailer\Transport\Dsn('brevo+api', 'default', (string) ($config['key'] ?? ''))));
        Schema::defaultStringLength(191);
        \App\Support\Parametres::appliquer();   // réglages saisis dans l'administration (Wave, réseaux, contacts)

        // Images envoyées : adresse construite sur le site réellement ouvert (et non sur APP_URL).
        // Sinon, si APP_URL vaut http://localhost alors qu'on travaille sur http://127.0.0.1:8000, les images
        // existantes restent « en chargement » dans le back-office et ne peuvent être ni retirées ni remplacées.
        if (! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => request()->getSchemeAndHttpHost().'/storage']);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
