<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => \App\Enums\RoleUser::Admin])->save();
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee('Tableau de bord');
});