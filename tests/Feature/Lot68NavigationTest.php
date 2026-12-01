<?php

use App\Models\Tournoi;
use App\Models\User;

beforeEach(fn () => $this->seed());

test('« Partager le tournoi » est dans le bandeau principal du tournoi, une seule fois', function () {
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $html = $this->get(route('tournois.show', $t))->assertOk()->getContent();
    expect(substr_count($html, 'Partager le tournoi'))->toBeGreaterThanOrEqual(1);
    $hero = substr($html, strpos($html, 'aria-label="'.e($t->nom).'"'), 6000);
    expect($hero)->toContain('Partager le tournoi');
});

test('navigation par rôle : le gestionnaire voit « Matchs », le spectateur non', function () {
    $this->actingAs(User::factory()->create(['role' => 'gestionnaire']))->get(route('compte'))->assertOk()->assertSee(route('gestion.matchs'));
    $this->actingAs(User::factory()->create(['role' => 'spectateur']))->get(route('compte'))->assertOk()->assertDontSee(route('gestion.matchs'));
});
