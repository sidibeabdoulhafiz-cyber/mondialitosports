<?php

use App\Models\Tournoi;

/** En mode debug, Livewire refuse un composant à plusieurs éléments racines : on parcourt les pages dans ce mode. */
test('toutes les pages publiques s’affichent en mode debug, tournoi avec image de couverture compris', function () {
    $this->seed();
    config(['app.debug' => true]);
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $t->update(['photo_couverture' => 'tournois/couverture.jpg', 'logo' => 'logos/tournois/logo.png']);
    $f = $t->fixtures()->first();

    foreach (['/', '/tournois', '/actualites', '/a-propos', '/contact', '/billetterie', '/votes',
        "/tournois/{$t->slug}", "/tournois/{$t->slug}/matchs", "/tournois/{$t->slug}/matchs?vue=resultats", "/tournois/{$t->slug}/matchs/{$f->id}",
        "/tournois/{$t->slug}/classements", "/tournois/{$t->slug}/phase-finale", "/tournois/{$t->slug}/equipes",
        "/tournois/{$t->slug}/billetterie", "/tournois/{$t->slug}/votes", "/tournois/{$t->slug}/licences"] as $url) {
        $this->get($url)->assertOk();
    }

    $admin = \App\Models\User::where('role', 'admin')->first();
    $this->actingAs($admin);
    foreach (['/mon-espace', '/settings/profile', "/tournois/{$t->slug}/inscription"] as $url) {
        expect($this->get($url)->status())->toBeLessThan(500);
    }
});
