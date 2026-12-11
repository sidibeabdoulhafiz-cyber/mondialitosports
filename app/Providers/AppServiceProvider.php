<?php

namespace App\Providers;

use App\Contracts\EnvoiPush;
use App\Mail\Transport\TransportSecours;
use App\Models\ThemeTournoi;
use App\Models\User;
use App\Services\Push\EnvoiWebPush;
use App\Support\DiagnosticEmails;
use App\Support\OpensslWindows;
use App\Support\Parametres;
use App\Support\Seo;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        OpensslWindows::configurer();   // clés des notifications sous WAMP (Windows)

        // Notifications : Web Push standard (VAPID). Remplaçable par un transport Firebase plus tard.
        $this->app->bind(EnvoiPush::class, EnvoiWebPush::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Titre, description et données pour Google d'une page : effacés après chaque requête (sinon ils passeraient à
        // la page suivante dans un même processus : tests, serveur persistant)
        Event::listen(RequestHandled::class, function () {
            Seo::reinitialiser();
            ThemeTournoi::oublier();
        });

        $this->configureDefaults();
        $this->configurerDroits();

        // Adresse d'expédition invalide dans le .env (ex. « smtp-relay.brevo.com ») : au lieu d'une erreur 500
        // à l'inscription, on expédie depuis l'adresse de contact du site et on le signale dans le journal.
        if (! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            Log::warning('MAIL_FROM_ADDRESS invalide dans le .env : '.config('mail.from.address').'. Adresse de contact utilisée à la place.');
            config(['mail.from.address' => config('mondialito.email')]);
        }

        // Envoi des e-mails par l'API de Brevo (MAIL_MAILER=brevo ou failover)
        Mail::extend('brevo', fn (array $config) => (new BrevoTransportFactory(null, HttpClient::create(['timeout' => 15])))
            ->create(new Dsn('brevo+api', 'default', (string) ($config['key'] ?? ''))));
        // Envoi de secours journalisé (MAIL_MAILER=failover ou secours) : voir App\Mail\Transport\TransportSecours
        Mail::extend('secours', fn () => new TransportSecours(collect(DiagnosticEmails::moyens())
            ->mapWithKeys(fn ($nom) => [$nom => fn () => Mail::mailer($nom)->getSymfonyTransport()])->all()));
        Schema::defaultStringLength(191);
        Parametres::appliquer();   // réglages saisis dans l'administration (Wave, réseaux, contacts)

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

        // Règle simple à saisir sur téléphone, la même partout : 8 caractères, au moins une lettre et un chiffre.
        // E-mails du compte, rédigés pour Mondialito (bienvenue + confirmation, nouveau mot de passe).
        VerifyEmail::toMailUsing(fn ($user, string $url) => (new MailMessage)
            ->subject('Bienvenue chez Mondialito Sports')
            ->greeting('Bienvenue, '.Str::of($user->name)->before(' ')."\u{00A0}!")
            ->line('Votre compte Mondialito Sports est prêt, et vous êtes déjà connecté.')
            ->line('Confirmez simplement votre adresse e-mail : c’est là que nous envoyons vos billets à QR code et la confirmation de vos paiements.')
            ->action('Confirmer mon adresse', $url)
            ->line('Ce lien est valable 60 minutes. Vous n’êtes pas à l’origine de cette inscription ? Ignorez ce message.'));

        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Votre nouveau mot de passe Mondialito Sports')
            ->greeting('Nouveau mot de passe')
            ->line('Vous avez demandé à changer le mot de passe de votre compte Mondialito Sports.')
            ->action('Choisir un mot de passe', url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)))
            ->line('Ce lien est valable '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60).' minutes. Si vous n’avez rien demandé, ignorez cet e-mail : votre mot de passe reste le même.'));

        // En production, toutes les adresses générées sont en https (liens des e-mails, QR codes, retour de paiement).
        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());
    }

    /**
     * Droits d'accès centralisés (mission §1 et §4). Les règles par objet sont dans app/Policies
     * (Equipe : gerer · Paiement : voir, agir · Ticket : voir) ; ici les droits liés au rôle.
     * Toute nouvelle page doit passer par l'une de ces portes, et tests/Feature/Lot60DroitsTest.php
     * vérifie la matrice rôle × page.
     */
    private function configurerDroits(): void
    {
        Gate::define('administrer', fn (User $u) => $u->estAdmin());
        Gate::define('controler-billets', fn (User $u) => $u->peutControler());
        Gate::define('gerer-des-equipes', fn (User $u) => $u->peutGererEquipe());
    }
}
