<?php

use App\Livewire\Auth\VerifierCode;
use App\Mail\CodeVerification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/** Code envoyé par e-mail au dernier envoi (lu dans le message). */
function dernierCode(): string
{
    $code = null;
    Mail::assertSent(CodeVerification::class, function ($m) use (&$code) {
        $code = $m->code;

        return true;
    });

    return $code;
}

beforeEach(fn () => Mail::fake());

test('inscription : un code à 6 chiffres part par e-mail, chiffré en base', function () {
    $this->post(route('register.store'), ['name' => 'Awa Koné', 'email' => 'awa@exemple.com', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1'])
        ->assertRedirect(route('email.code'));
    $u = User::where('email', 'awa@exemple.com')->firstOrFail();
    $code = dernierCode();
    expect($code)->toMatch('/^\d{6}$/')->and($u->email_code)->not->toBe($code)->and($u->hasVerifiedEmail())->toBeFalse();
    $this->get(route('email.code'))->assertOk()->assertSee('Dernière étape')->assertSee('awa@exemple.com');

    $mail = new CodeVerification($u, $code);
    $mail->assertSeeInHtml($code)->assertSeeInHtml('Saisir mon code')->assertDontSeeInHtml('Laravel');
});

test('code juste : compte confirmé, message merci et bienvenue, retour à la page d’origine', function () {
    $offre = \App\Models\OffreBillet::create(['tournoi_id' => \App\Models\Tournoi::create(['nom' => 'Coupe', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(), 'max_equipe' => 8, 'max_equipe_poule' => 4, 'statut' => 'ouvert'])->id, 'libelle' => 'Tribune', 'prix' => 1000]);
    $this->withSession(['url.intended' => route('billetterie.offre', $offre)])
        ->post(route('register.store'), ['name' => 'Awa Koné', 'email' => 'awa@exemple.com', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1']);
    $code = dernierCode();

    Livewire::test(VerifierCode::class)->set('code', '000000' === $code ? '111111' : '000000')->call('valider')->assertHasErrors(['code']);
    Livewire::test(VerifierCode::class)->set('code', substr($code, 0, 3).' '.substr($code, 3))->call('valider')
        ->assertHasNoErrors()->assertRedirect(route('billetterie.offre', $offre));
    expect(User::where('email', 'awa@exemple.com')->first()->hasVerifiedEmail())->toBeTrue();
    expect(session('bienvenue'))->toBe('Merci et bienvenue Awa ! Votre compte est confirmé.');
    $this->get(route('billetterie.offre', $offre))->assertSee('Merci et bienvenue Awa');
});

test('depuis un autre appareil (non connecté) : adresse + code, puis connexion automatique', function () {
    $u = User::factory()->unverified()->create(['email' => 'moussa@exemple.com', 'name' => 'Moussa Traoré']);
    $u->sendEmailVerificationNotification();
    $code = dernierCode();
    $this->assertGuest();
    $this->get(route('email.code', ['email' => 'moussa@exemple.com']))->assertOk()->assertSee('moussa@exemple.com');

    Livewire::withQueryParams(['email' => 'moussa@exemple.com'])->test(VerifierCode::class)
        ->assertSet('email', 'moussa@exemple.com')->set('code', $code)->call('valider')->assertRedirect(route('compte.demarrer'));
    $this->assertAuthenticatedAs($u->fresh());
    $this->get(route('compte.demarrer'))->assertSee('Merci et bienvenue Moussa');
});

test('code limité : 5 essais, expiration, renvoi après 60 secondes ; connexion pré-remplie avec l’adresse', function () {
    $u = User::factory()->unverified()->create();
    $u->sendEmailVerificationNotification();
    $c = Livewire::actingAs($u)->test(VerifierCode::class);
    foreach (range(1, 5) as $i) {
        $c->set('code', '99999'.($i % 10))->call('valider');
    }
    $c->set('code', dernierCode())->call('valider')->assertHasErrors(['code']);
    expect($u->fresh()->hasVerifiedEmail())->toBeFalse();

    $c->call('renvoyer')->assertHasErrors(['code']);   // trop tôt
    $this->travel(61)->seconds();
    $c->call('renvoyer')->assertHasNoErrors();
    Mail::assertSent(CodeVerification::class, 2);

    $u->forceFill(['email_code_expire_at' => now()->subMinute()])->save();
    $c->set('code', '123456')->call('valider')->assertHasErrors(['code']);

    \Illuminate\Support\Facades\Auth::logout();
    $this->get(route('login', ['email' => 'moussa@exemple.com']))->assertSee('value="moussa@exemple.com"', false);
});
