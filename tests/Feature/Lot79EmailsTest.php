<?php

use App\Filament\Pages\Emails;
use App\Mail\Transport\TransportSecours;
use App\Models\EmailJournal;
use App\Models\User;
use App\Support\DiagnosticEmails;
use App\Support\Parametres;
use Livewire\Livewire;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

function transportEssai(?string $erreur): TransportInterface
{
    return new class($erreur) implements TransportInterface
    {
        public int $envois = 0;

        public function __construct(private ?string $erreur) {}

        public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
        {
            if ($this->erreur) {
                throw new TransportException($this->erreur);
            }
            $this->envois++;

            return new SentMessage($message, $envelope ?? Envelope::create($message));
        }

        public function __toString(): string
        {
            return 'essai';
        }
    };
}

function emailEssai(): Email
{
    return (new Email)->from('contact@mondialitosports.com')->to(new Address('joueur@exemple.ci'))->subject('123456 : votre code Mondialito Sports')->text('x');
}

test('secours : Brevo refusé → boîte e-mail ; chaque envoi est journalisé avec le moyen, sans le code', function () {
    $smtp = transportEssai(null);
    config(['mail.default' => 'failover']);
    app()->instance('secours.essai', new TransportSecours(['brevo' => fn () => transportEssai('Unauthorized: unrecognised IP address 1.2.3.4'), 'smtp' => fn () => $smtp]));
    \Illuminate\Support\Facades\Mail::extend('secours', fn () => app('secours.essai'));
    app('mail.manager')->forgetMailers();
    \Illuminate\Support\Facades\Mail::raw('x', fn ($m) => $m->to('joueur@exemple.ci')->subject('123456 : votre code Mondialito Sports'));

    $j = EmailJournal::sole();
    expect($smtp->envois)->toBe(1)->and($j->statut)->toBe('envoye')->and($j->moyen)->toBe('smtp')
        ->and($j->destinataire)->toBe('joueur@exemple.ci')->and($j->sujet)->not->toContain('123456');
    expect(DiagnosticEmails::conseil('brevo : Unauthorized: unrecognised IP address'))->toContain('IP autorisées');
});

test('secours : tout échoue → aucune erreur pour l’utilisateur, un « non envoyé » visible (plus de journal silencieux)', function () {
    $r = (new TransportSecours(['brevo' => fn () => transportEssai('sender not valid'), 'smtp' => fn () => transportEssai('Failed to authenticate (535)')]))->send(emailEssai());
    expect($r)->toBeNull()->and(EmailJournal::sole()->statut)->toBe('echec')->and(EmailJournal::sole()->erreur)->toContain('535')
        ->and(EmailJournal::sole()->sujet)->not->toContain('123456');
});

test('MAIL_MAILER=log : l’e-mail est noté « pas envoyé (fichier) », plus « envoyé »', function () {
    config(['mail.default' => 'log']);
    \Illuminate\Support\Facades\Mail::raw('x', fn ($m) => $m->to('a@b.ci')->subject('Votre nouveau mot de passe'));
    expect(EmailJournal::sole()->statut)->toBe('non_envoye')->and(EmailJournal::sole()->moyen)->toBe('log');
});

test('MAIL_MAILER=failover passe par le secours journalisé ; ordre selon la configuration', function () {
    config(['mail.mailers.brevo.key' => 'xkeysib-test', 'mail.mailers.smtp.host' => 'mail.exemple.ci', 'mail.mailers.smtp.username' => 'contact@exemple.ci']);
    expect(DiagnosticEmails::moyens())->toBe(['brevo', 'smtp', 'sendmail'])
        ->and(app('mail.manager')->mailer('failover')->getSymfonyTransport())->toBeInstanceOf(TransportSecours::class);
    expect(DiagnosticEmails::nettoyer('Bad key xkeysib-abc123-XYZ'))->not->toContain('abc123');
});

test('Réglages → E-mails : clé Brevo chiffrée, jamais réaffichée, appliquée à l’envoi ; journal visible', function () {
    $this->seed();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    EmailJournal::create(['destinataire' => 'a@b.ci', 'sujet' => 'Essai', 'statut' => 'echec', 'erreur' => 'brevo : Key not found']);

    Livewire::test(Emails::class)->assertSee('ne sont pas partis')->assertSee('Key not found')
        ->set('data.brevo_api_key', 'xkeysib-secret-123')->set('data.mail_expediteur', 'contact@mondialitosports.com')->call('enregistrer')
        ->assertHasNoErrors()->assertDontSee('xkeysib-secret-123');

    expect(\App\Models\Parametre::where('cle', 'brevo_api_key')->value('valeur'))->not->toContain('secret')
        ->and(Parametres::valeur('brevo_api_key'))->toBeNull();
    config(['mail.mailers.brevo.key' => null]);
    Parametres::appliquer();
    expect(config('mail.mailers.brevo.key'))->toBe('xkeysib-secret-123')->and(config('mail.from.address'))->toBe('contact@mondialitosports.com');
});
