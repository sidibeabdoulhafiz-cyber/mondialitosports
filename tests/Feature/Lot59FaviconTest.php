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

test('Google : /favicon.ico (Mondialito) est déclaré en premier, adresse explorable de 48 px', function () {
    $this->seed();
    $html = $this->get('/')->assertOk()->getContent();
    expect(strpos($html, '<link rel="icon" href="/favicon.ico" sizes="48x48">'))->toBeLessThan(strpos($html, 'data:image/png;base64'));
    $r = $this->get('/favicon.ico')->assertOk()->assertHeader('Content-Type', 'image/x-icon');
    expect(md5((string) file_get_contents($r->baseResponse->getFile()->getPathname())))->toBe(md5_file(resource_path('icones/onglet.ico')));
    expect(file_get_contents(public_path('.htaccess')))->toContain('RewriteRule ^favicon\.ico$ index.php [L]');
});
