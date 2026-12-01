<?php

test('favicon Mondialito sur le site, l’espace tournoi et les pages d’erreur', function () {
    foreach (['/', '/guide', '/page-qui-n-existe-pas'] as $url) {
        $this->get($url)->assertSee('/favicon.svg?v=4', false);
    }
    expect(file_get_contents(public_path('favicon.svg')))->toContain('Mondialito Sports')->not->toContain('#FF2D20')
        ->and(getimagesize(public_path('apple-touch-icon.png'))[0])->toBe(180);
});
