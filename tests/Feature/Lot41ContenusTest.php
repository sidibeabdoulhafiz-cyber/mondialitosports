<?php

use App\Filament\Resources\PagesLegales\Pages\ManagePagesLegales;
use App\Models\PageLegale;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

beforeEach(fn () => $this->seed());

test('pages légales : aucun terme technique ni nom de technologie', function () {
    foreach (['legal.confidentialite', 'legal.conditions', 'legal.cookies'] as $r) {
        $html = $this->get(route($r))->assertOk()->getContent();
        $texte = strip_tags(substr($html, strpos($html, '<article'), strpos($html, '</article>') - strpos($html, '<article')));
        foreach (['Brevo', 'Laravel', 'LWS', 'Livewire', 'XSRF', 'session', 'https', 'IP', 'serveur', 'base de données', 'navigateur pour vous envoyer', 'journaux techniques', config('session.cookie')] as $mot) {
            expect(str_contains($texte, $mot))->toBeFalse("« $mot » trouvé sur ".route($r));
        }
    }
});

test('pages légales modifiables dans l’administration, texte par défaut rétablissable', function () {
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $p = PageLegale::where('slug', 'cookies')->firstOrFail();
    Livewire::test(ManagePagesLegales::class)->assertSee('Politique de cookies')
        ->callTableAction('edit', $p, ['titre' => 'Nos cookies', 'contenu' => '<h2>Nouveau titre</h2><p>Écrivez-nous à {email}.</p>'])->assertHasNoTableActionErrors();
    $this->get(route('legal.cookies'))->assertOk()->assertSee('Nos cookies')->assertSee('Nouveau titre')->assertDontSee('{email}');
    Livewire::test(ManagePagesLegales::class)->callTableAction('reinitialiser', $p->fresh());
    $this->get(route('legal.cookies'))->assertSee('Politique de cookies')->assertSee('aucun cookie publicitaire');
});

test('pages d’erreur : message clair et boutons vers des pages qui fonctionnent', function () {
    $t = Tournoi::actif();
    $r = $this->get('/une-page-qui-n-existe-pas')->assertNotFound()->assertSee('Page introuvable')->assertSee('Accueil du site')->assertSee('Page précédente');
    if ($t) {
        $r->assertSee(route('tournois.show', $t), false);
    }
    Route::get('/_test/403', fn () => abort(403));
    Route::get('/_test/500', fn () => throw new RuntimeException('panne'));
    Route::get('/_test/419', fn () => abort(419));
    Route::get('/_test/505', fn () => abort(505));
    $this->get('/_test/403')->assertForbidden()->assertSee('Accès réservé')->assertSee('Se connecter');
    $this->actingAs(User::factory()->create())->get('/_test/403')->assertSee('Mon espace')->assertDontSee('Se connecter');
    config(['app.debug' => false]);
    $this->get('/_test/500')->assertStatus(500)->assertSee('Petit souci de notre côté')->assertSee('Réessayer');
    $this->get('/_test/419')->assertStatus(419)->assertSee('Page expirée');
    $this->get('/_test/505')->assertStatus(505)->assertSee('Erreur 505')->assertSee('Accueil du site');
});

test('hero du tournoi : sans logo ni mention « organisé par », dates et ville en texte ; couverture sur l’accueil seulement', function () {
    $t = Tournoi::actif() ?? Tournoi::firstOrFail();
    $t->update(['logo' => 'tournois/logo-test.png', 'photo_couverture' => 'tournois/couverture-test.jpg', 'est_mondialito' => false, 'organisateur' => 'ASC Quartier']);
    $html = $this->get(route('tournois.show', $t))->assertOk()
        ->assertDontSee('Organisé par Mondialito')->assertDontSee('Géré par Mondialito')->assertDontSee('Appartient à')
        ->assertSee('couverture-test.jpg')->assertSee($t->date_debut->translatedFormat('j M'))->getContent();
    $hero = substr($html, strpos($html, '<section class="relative isolate'), 4000);
    expect(str_contains($hero, 'logo-test.png'))->toBeFalse();
    foreach (['tournois.matchs', 'tournois.classements', 'tournois.billets'] as $r) {
        $h = $this->get(route($r, $t))->assertOk()->getContent();
        $bandeau = substr($h, strpos($h, '<section class="relative isolate'), 3000);
        expect(str_contains($bandeau, 'couverture-test.jpg'))->toBeFalse("couverture sur $r");
    }
    $this->get(route('tournois'))->assertDontSee('Appartient à')->assertDontSee('Géré par Mondialito');
});

test('page Sécurité : retour au profil et accès au tournoi en cours ; YouTube a sa vraie icône', function () {
    $t = Tournoi::actif();
    $r = $this->actingAs(User::factory()->create())->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))->assertOk()->assertSee('Mon profil')->assertSee(route('profile.edit'), false);
    if ($t) {
        $r->assertSee('Tournoi en cours')->assertSee(route('tournois.show', $t), false);
    }
    config(['mondialito.reseaux.YouTube' => 'https://youtube.com/@mondialito']);
    $this->get(route('accueil'))->assertSee('M21.6 7.2a2.6 2.6', false);
});
