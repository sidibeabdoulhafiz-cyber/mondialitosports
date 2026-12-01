<?php

use App\Http\Controllers\IconeController;

test('favicon Mondialito intégré à la page sur le site, l’espace tournoi et les pages d’erreur', function () {
    $uri = IconeController::ongletEnLigne();
    foreach (['/', '/guide', '/page-qui-n-existe-pas'] as $url) {
        $this->get($url)->assertSee($uri, false)->assertSee('/icones/iphone-180.png', false);
    }
    expect(file_get_contents(public_path('favicon.svg')))->toContain('Mondialito Sports')->not->toContain('#FF2D20')
        ->and(getimagesize(resource_path('icones/iphone-180.png'))[0])->toBe(180);
});

test('les icônes sont servies par l’application', function () {
    $this->get('/icones/application-192.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get('/icones/inconnue.png')->assertNotFound();
    $this->get('/icones/..%2F.env')->assertNotFound();
});
