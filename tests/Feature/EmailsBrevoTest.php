<?php

use App\Filament\Pages\Parametres;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport;

test('le transport Brevo (API) est disponible et se règle par BREVO_API_KEY', function () {
    config(['mail.mailers.brevo.key' => 'xkeysib-cle-de-test']);
    expect(Mail::mailer('brevo')->getSymfonyTransport())->toBeInstanceOf(BrevoApiTransport::class);
});

test('en production (failover) : Brevo, puis la boîte LWS, puis le journal', function () {
    config(['mail.default' => 'failover', 'mail.mailers.failover.mailers' => ['brevo', 'smtp', 'log']]);
    expect(Parametres::modeEmails())->toBe('Brevo (API), puis Boîte e-mail LWS (SMTP), puis Journal du site (aucun envoi réel)');
});

test('Paramètres : l’e-mail d’essai part vers l’administrateur connecté', function () {
    $this->seed();
    Mail::fake();
    $admin = User::where('role', 'admin')->firstOrFail();
    $this->actingAs($admin)->get('/admin/parametres')->assertOk()->assertSee('Envoi actuel');
    Livewire::actingAs($admin)->test(Parametres::class)->callAction('essaiEmail')->assertNotified();
});
