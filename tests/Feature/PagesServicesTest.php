<?php

use App\Support\PagesServices;

test('chaque page de service a son titre, sa FAQ et ses données structurées', function () {
    foreach (PagesServices::PAGES as $slug => $p) {
        $this->get('/'.$slug)->assertOk()
            ->assertSee('<title>'.e($p['onglet']).'</title>', false)
            ->assertSee($p['faq'][0][0])
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"Service"', false);
    }
});

test('les pages de service sont dans le sitemap et reliées depuis l’accueil', function () {
    $sitemap = $this->get('/sitemap.xml')->assertOk();
    $accueil = $this->get('/')->assertOk();
    foreach (array_keys(PagesServices::PAGES) as $slug) {
        $sitemap->assertSee(url('/'.$slug), false);
        $accueil->assertSee('href="'.url('/'.$slug).'"', false);
    }
});

test('robots.txt ferme les zones privées et donne le sitemap', function () {
    app()->detectEnvironment(fn () => 'production');
    $r = $this->get('/robots.txt')->assertOk()->assertSee('Allow: /', false)->assertSee('Sitemap: '.route('sitemap'), false);
    foreach (['/admin', '/mon-espace', '/mes-billets/', '/gestion-matchs', '/paiement/', '/se-connecter'] as $c) {
        $r->assertSee('Disallow: '.$c, false);
    }
});

test('en production, les services sont indexables et les zones privées jamais', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->get('/organisation-de-tournois')->assertSee('index, follow, max-image-preview:large', false)
        ->assertSee('<link rel="canonical" href="'.url('/organisation-de-tournois').'">', false)
        ->assertSee('<h1', false);
    $this->get('/se-connecter')->assertRedirect();
    \App\Support\Seo::reinitialiser();
    $this->get('/contact')->assertSee('index, follow', false);
    $this->actingAs(\App\Models\User::factory()->create())->get('/mon-espace')->assertSee('noindex', false);
    expect(request()->create('/mon-espace/billets')->is(...\App\Support\Seo::CHEMINS_PRIVES))->toBeTrue();
});
