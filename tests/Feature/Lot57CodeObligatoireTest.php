<?php

use App\Mail\CodeVerification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('compte non confirmé : espace, billets, paiements et équipes renvoient vers la page du code ; un code part tout seul', function () {
    Mail::fake();
    $u = User::factory()->unverified()->create();
    $this->actingAs($u);
    foreach (['compte', 'compte.billets', 'compte.paiements', 'compte.equipes', 'compte.demarrer', 'dashboard'] as $r) {
        $this->get(route($r))->assertRedirect(route('email.code'));
    }
    $this->get(route('email.code'))->assertOk()->assertSee('Un code de confirmation vient de partir');
    Mail::assertSent(CodeVerification::class, 1);
    // pas de nouvel envoi à chaque visite (délai de renvoi)
    $this->get(route('email.code'))->assertOk();
    Mail::assertSent(CodeVerification::class, 1);
});

test('après le bon code : l’espace s’ouvre', function () {
    Mail::fake();
    $u = User::factory()->unverified()->create();
    $this->actingAs($u);
    app(\App\Services\CodeVerificationService::class)->envoyer($u);
    $code = null;
    Mail::assertSent(CodeVerification::class, function ($m) use (&$code) { $code = $m->code; return true; });
    \Livewire\Livewire::test(\App\Livewire\Auth\VerifierCode::class)->set('code', $code)->call('valider');
    expect($u->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->get(route('compte'))->assertOk();
});

test('connexion d’un compte non confirmé : direction la page du code', function () {
    $u = User::factory()->unverified()->create(['password' => bcrypt('motdepasse1')]);
    $this->post(route('login.store'), ['email' => $u->email, 'password' => 'motdepasse1']);
    $this->get(route('dashboard'))->assertRedirect(route('email.code'));
});
