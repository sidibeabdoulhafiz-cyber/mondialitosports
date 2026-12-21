<?php

use App\Models\User;
use App\Support\Fetes;
use App\Support\Parametres;
use Livewire\Livewire;

test('automatique : Noël du 15 au 31 décembre, Nouvel An du 1er au 7 janvier, rien sinon', function () {
    $this->travelTo('2026-12-20 10:00');
    expect(Fetes::enCours())->toBe('noel');
    $this->travelTo('2027-01-03 10:00');
    expect(Fetes::enCours())->toBe('nouvel-an')->and(Fetes::annee())->toBe(2027);
    $this->travelTo('2027-03-10 10:00');
    expect(Fetes::enCours())->toBeNull();
});

test('activé ou désactivé dans les paramètres, quelle que soit la date', function () {
    $this->travelTo('2027-03-10 10:00');
    Parametres::enregistrer(['decor_noel' => 'oui']);
    expect(Fetes::enCours())->toBe('noel');
    Parametres::enregistrer(['decor_nouvel_an' => 'oui']);
    expect(Fetes::enCours())->toBe('nouvel-an');   // le Nouvel An passe avant Noël

    $this->travelTo('2026-12-20 10:00');
    Parametres::enregistrer(['decor_noel' => 'non', 'decor_nouvel_an' => 'auto']);
    expect(Fetes::enCours())->toBeNull();
});

test('le décor ne s’affiche que sur l’accueil', function () {
    $this->travelTo('2026-12-20 10:00');
    $this->get('/')->assertOk()->assertSee('fete-ciel', false)->assertSee('fete-scene', false)->assertSee('Noël dans');
    $this->get('/contact')->assertOk()->assertDontSee('fete-ciel', false);

    $this->travelTo('2027-01-02 10:00');
    $this->get('/')->assertSee('Bonne et heureuse année 2027', false)->assertDontSee('fete-scene', false);
});

test('l’administrateur règle les décors dans les paramètres', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Livewire::test(\App\Filament\Pages\Parametres::class)
        ->assertSee('Décors de fête')
        ->set('data.decor_noel', 'non')->set('data.decor_nouvel_an', 'oui')
        ->call('enregistrer')->assertHasNoErrors();
    expect(Fetes::mode('decor_noel'))->toBe('non')->and(Fetes::mode('decor_nouvel_an'))->toBe('oui');
});

test('feuille de style absente du dossier web : aucun décor plutôt qu’une page cassée', function () {
    $this->travelTo('2026-12-20 10:00');
    app()->usePublicPath(sys_get_temp_dir().'/ms-sans-fetes');
    expect(Fetes::enCours())->toBeNull();
});
