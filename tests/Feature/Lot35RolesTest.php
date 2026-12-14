<?php

use App\Models\Tournoi;
use App\Models\User;

beforeEach(function () {
    $this->seed();
    $this->ouvert = Tournoi::create(['nom' => 'Coupe ouverte', 'description' => 'Test', 'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(20),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'statut' => 'ouvert']);
});

test('spectateur : aucun lien « Inscrire une équipe » ni onglet Inscription', function () {
    $s = User::factory()->create();
    $lien = route('tournois.inscription', $this->ouvert);
    foreach ([route('tournois.show', $this->ouvert), route('tournois.matchs', $this->ouvert), route('accueil'), route('tournois')] as $page) {
        $this->actingAs($s)->get($page)->assertOk()->assertDontSee($lien, false)->assertDontSee('Inscrire une équipe');
    }
    $this->actingAs($s)->get(route('compte'))->assertDontSee($lien, false);
});

test('président et visiteur non connecté : le lien d’inscription est visible', function () {
    $lien = route('tournois.inscription', $this->ouvert);
    $this->get(route('tournois.show', $this->ouvert))->assertOk()->assertSee($lien, false);
    $p = User::factory()->create(['role' => 'president']);
    $this->actingAs($p)->get(route('tournois.show', $this->ouvert))->assertOk()->assertSee($lien, false);
    $this->actingAs($p)->get(route('compte'))->assertSee('Inscrire une équipe : Coupe ouverte');
});

test('chaque rôle a son espace', function () {
    // Spectateur : billets, paiements, demande de présidence ; pas d'équipe, pas de contrôle, pas d'administration
    $this->actingAs(User::factory()->create())->get(route('compte'))->assertOk()
        ->assertSee('Vous êtes président d’une équipe ?')->assertDontSee('Mon équipe et licences')
        ->assertDontSee('Contrôle à l’entrée')->assertDontSee('À traiter dans l’administration')
        // La demande de présidence n'est pas un appel à l'action : en bas de page, repliée
        ->assertSeeInOrder(['Billets valides', 'Vous êtes président d’une équipe ?'])->assertSee('<details class="group">', false);

    // Contrôleur : le scanner en premier, pas de demande de présidence
    $this->actingAs(User::factory()->create(['role' => 'controleur']))->get(route('compte'))->assertOk()
        ->assertSee('Scannez le QR code des billets')->assertDontSee('Vous êtes président d’une équipe ?')->assertDontSee('Mon équipe et licences');

    // Président : son équipe, pas de demande
    $this->actingAs(User::factory()->create(['role' => 'president']))->get(route('compte'))->assertOk()
        ->assertSee('Mon équipe et licences')->assertDontSee('Vous êtes président d’une équipe ?');

    // Administrateur : les décisions en attente
    $admin = User::where('role', 'admin')->firstOrFail();
    User::factory()->create(['demande_president' => true]);
    $this->actingAs($admin)->get(route('compte'))->assertOk()
        ->assertSee('À traiter dans l’administration')->assertSee('Demandes de présidence')->assertDontSee('Vous êtes président d’une équipe ?');
});
