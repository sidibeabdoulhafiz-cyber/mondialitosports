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
