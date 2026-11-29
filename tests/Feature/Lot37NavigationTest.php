<?php

use App\Models\Tournoi;
use App\Models\User;

beforeEach(fn () => $this->seed());

test('pages légales : confidentialité, conditions, cookies, liées dans le pied de page et le plan du site', function () {
    $this->get(route('legal.confidentialite'))->assertOk()->assertSee('Politique de confidentialité')->assertSee('loi ivoirienne n° 2013-450')->assertSee('ARTCI');
    $this->get(route('legal.conditions'))->assertOk()->assertSee('Conditions générales d’utilisation')->assertSee('président d’équipe');
    $this->get(route('legal.cookies'))->assertOk()->assertSee('aucun cookie publicitaire')->assertDontSee(config('session.cookie'));

    $this->get(route('accueil'))->assertOk()
        ->assertSee('Confiance et support')->assertSee('Équipes et tournois')
        ->assertSee(route('legal.confidentialite'), false)->assertSee(route('legal.conditions'), false)->assertSee(route('legal.cookies'), false)
        ->assertSee('Tous droits réservés');
    $this->get(route('sitemap'))->assertOk()->assertSee(route('legal.confidentialite'), false);
});

test('espace du tournoi : menu du compte vers Mon espace, paiements, sécurité et déconnexion', function () {
    $t = Tournoi::actif() ?? Tournoi::firstOrFail();
    $this->get(route('tournois.show', $t))->assertOk()->assertSee('Connexion')->assertDontSee('Se déconnecter');

    $u = User::factory()->create(['name' => 'Awa Koné']);
    $this->actingAs($u)->get(route('tournois.matchs', $t))->assertOk()
        ->assertSee('Mon compte')->assertSee(route('compte'), false)->assertSee(route('compte.paiements'), false)
        ->assertSee(route('security.edit'), false)->assertSee('Se déconnecter')->assertSee(route('logout'), false);
    // Le pied de page du tournoi aussi
    $this->actingAs($u)->get(route('tournois.show', $t))->assertSee('Mon espace')->assertSee('Politique de confidentialité');

    $this->actingAs($u)->post(route('logout'))->assertRedirect();
    $this->assertGuest();
});

test('espace utilisateur : accès au tournoi en cours ; Profil et Sécurité : retour à Mon espace et bouton Fermer', function () {
    $t = Tournoi::actif();
    $u = User::factory()->create();
    $r = $this->actingAs($u)->get(route('compte'))->assertOk();
    if ($t) {
        $r->assertSee('Tournoi en cours')->assertSee(route('tournois.show', $t), false);
    }
    foreach (['security.edit', 'profile.edit'] as $page) {
        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()])->get(route($page))->assertOk()->assertSee('Fermer cette page')->assertSee(route('compte'), false);
    }
});
