<?php

use App\Models\User;

beforeEach(fn () => $this->seed());

test('connexion : 5 essais par minute au plus, puis blocage', function () {
    $u = User::factory()->create(['email' => 'awa@exemple.com']);
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login.store'), ['email' => 'awa@exemple.com', 'password' => 'mauvais'])->assertSessionHasErrors();
    }
    $r = $this->post(route('login.store'), ['email' => 'awa@exemple.com', 'password' => 'password']);
    expect($r->status())->toBe(429);
    $this->assertGuest();
});

test('mot de passe oublié : la réponse ne révèle pas si l’adresse existe', function () {
    \Illuminate\Support\Facades\Notification::fake();
    $this->post(route('password.email'), ['email' => User::factory()->create()->email])->assertSessionHas('status')->assertSessionHasNoErrors();
    $this->flushSession();
    $this->post(route('password.email'), ['email' => 'personne@exemple.com'])->assertSessionHas('status', trans('passwords.sent'))->assertSessionHasNoErrors();
});

test('cookie de session sécurisé dès que le site est en https', function () {
    expect(config('session.http_only'))->toBeTrue()->and(config('session.same_site'))->toBe('lax');
    $cfg = require config_path('session.php');
    expect($cfg)->toHaveKey('secure');
});
