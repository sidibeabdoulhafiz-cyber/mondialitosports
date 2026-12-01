<?php

test('application installable : nom et logo officiels, raccourcis, page hors ligne autonome', function () {
    $m = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
    expect($m['name'])->toBe('Mondialito Sports')->and($m['display'])->toBe('standalone')
        ->and(collect($m['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512')
        ->and($m['shortcuts'])->not->toBeEmpty();
    $html = file_get_contents(public_path('hors-ligne.html'));
    expect($html)->toContain('Pas de connexion')->not->toContain('{{');   // fichier statique, sans PHP ni base de données
});

test('service worker : jamais de page HTML ni de données sensibles en cache', function () {
    $sw = file_get_contents(public_path('sw.js'));
    foreach (['/admin', '/livewire', '/paiement', '/webhooks', '/mon-espace', '/controle', '/gestion-matchs', '/storage'] as $chemin) {
        expect($sw)->toContain("'$chemin'");
    }
    // Navigation : réseau d'abord, la page hors ligne seulement en cas d'échec — jamais une page mise en cache
    expect($sw)->toContain("req.mode === 'navigate'")->toContain('fetch(req).catch(() => caches.match(HORS_LIGNE))')
        ->and($sw)->toContain("if (req.method !== 'GET') return;");
    $this->get('/')->assertOk()->assertSee('/manifest.webmanifest', false);
});
