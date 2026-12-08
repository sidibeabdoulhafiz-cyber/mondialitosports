<?php

use App\Http\Controllers\IconeController;
use App\Support\IconeSite;

test('favicon Mondialito intégré à la page sur le site, l’espace tournoi et les pages d’erreur', function () {
    foreach (['/', '/guide', '/page-qui-n-existe-pas'] as $url) {
        $this->get($url)->assertSee(IconeSite::url('onglet-48.png'), false)->assertSee('/icones/iphone-180.png', false);
    }
    expect(IconeController::ongletEnLigne())->toStartWith('data:image/png;base64,');
    expect(file_get_contents(public_path('favicon.svg')))->toContain('Mondialito Sports')->not->toContain('#FF2D20')
        ->and(getimagesize(resource_path('icones/iphone-180.png'))[0])->toBe(180);
});

test('les icônes sont servies par l’application', function () {
    $this->get('/icones/application-192.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get('/icones/inconnue.png')->assertNotFound();
    $this->get('/icones/..%2F.env')->assertNotFound();
});

test('Google : une icône de 48 px servie par l’application est déclarée en premier', function () {
    $this->seed();
    $html = $this->get('/')->assertOk()->getContent();
    expect(strpos($html, '<link rel="icon" href="/icones/onglet-48.png?v='))->toBeLessThan(strpos($html, 'rel="apple-touch-icon"'));
    expect(getimagesize(resource_path('icones/onglet-48.png'))[0])->toBe(48);
    $r = $this->get('/favicon.ico')->assertOk()->assertHeader('Content-Type', 'image/x-icon');
    expect(md5((string) file_get_contents($r->baseResponse->getFile()->getPathname())))->toBe(md5_file(resource_path('icones/onglet.ico')));
    expect(file_get_contents(public_path('.htaccess')))->toContain('RewriteRule ^favicon\.ico$ index.php [L]');
});
