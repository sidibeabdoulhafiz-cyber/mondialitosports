<?php

use App\Models\Tournoi;

test('tournoi sur téléphone : barre d’onglets en bas (4 rubriques + Plus), le tournoi en haut comme une application', function () {
    $this->seed();
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $html = $this->get(route('tournois.classements', $t))->assertOk()->getContent();
    expect($html)->toContain('fixed inset-x-0 bottom-0 z-40')->toContain('Autres rubriques')->toContain('>Plus<')
        ->and(substr_count($html, 'aria-label="Rubriques du tournoi"'))->toBe(2);   // en haut (tablette, ordinateur) et en bas (téléphone)
    // la page ouverte est signalée dans la barre du bas
    expect(substr_count($html, 'aria-current="page"'))->toBe(2)->and($html)->toContain($t->nom.' : accueil du tournoi')->toContain('Site Mondialito Sports');
});
