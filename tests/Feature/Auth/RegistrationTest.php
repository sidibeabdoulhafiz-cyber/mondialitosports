<?php

use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'motdepasse1',
        'password_confirmation' => 'motdepasse1',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('email.code', absolute: false));   // connecté tout de suite, dernière étape : le code reçu par e-mail

    $this->assertAuthenticated();
});