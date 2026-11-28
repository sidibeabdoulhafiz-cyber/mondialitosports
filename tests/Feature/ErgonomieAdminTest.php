<?php

use App\Livewire\Admin\Equipe\ListeEquipes;
use App\Livewire\Admin\Poules\GestionPoules;
use App\Livewire\Admin\Tournois\DetailTournoi;
use App\Livewire\Admin\Tournois\ListeTournois;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->toumodi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->autre = Tournoi::where('id', '!=', $this->toumodi->id)->firstOrFail();
});

test('le tournoi en cours de gestion se choisit dans le menu et suit l’administrateur de page en page', function () {
    $this->actingAs($this->admin)->get(route('admin.tournoi-courant', $this->autre))->assertRedirect();
    $this->actingAs($this->admin)->get(route('admin.matchs.index'))->assertOk()->assertSee('Tournoi en cours de gestion')->assertSee($this->autre->nom);

    // Ouvrir la vue d'ensemble d'un tournoi en fait le tournoi de travail
    $this->actingAs($this->admin)->get(route('admin.tournois.detail', $this->toumodi))->assertOk()->assertSee('Étape actuelle');
    Livewire::actingAs($this->admin)->test(ListeEquipes::class)->assertSet('tournoi_id', $this->toumodi->id);
});

test('la page Poules affiche tout de suite les poules du tournoi (elles étaient vides à l’ouverture)', function () {
    $this->actingAs($this->admin)->get(route('admin.tournoi-courant', $this->toumodi));
    Livewire::actingAs($this->admin)->test(GestionPoules::class)
        ->assertSet('tournoi_id', $this->toumodi->id)
        ->assertSee('Poule A');
});

test('vue d’ensemble : valider une inscription depuis le tournoi', function () {
    $e = Equipe::create(['tournoi_id' => $this->toumodi->id, 'ville_id' => $this->toumodi->ville_id, 'nom' => 'Nouvelle équipe', 'statut' => 'en_attente']);
    Livewire::actingAs($this->admin)->test(DetailTournoi::class, ['tournoi' => $this->toumodi])
        ->assertSee('Nouvelle équipe')
        ->call('decider', $e->id, 'approuve');
    expect($e->fresh()->statut->value)->toBe('approuve');

    foreach (['equipes', 'matchs', 'classement'] as $o) {
        Livewire::actingAs($this->admin)->test(DetailTournoi::class, ['tournoi' => $this->toumodi])->call('changerOnglet', $o)->assertOk();
    }
});

test('un tournoi qui a des équipes ou des matchs ne peut pas être supprimé', function () {
    Livewire::actingAs($this->admin)->test(ListeTournois::class)->call('supprimer', $this->toumodi->id);
    expect(Tournoi::whereKey($this->toumodi->id)->exists())->toBeTrue();

    $vide = Tournoi::create(['nom' => 'Brouillon vide', 'slug' => 'brouillon-vide', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(), 'statut' => 'brouillon', 'max_equipe' => 8, 'max_equipe_poule' => 4]);
    Livewire::actingAs($this->admin)->test(ListeTournois::class)->call('supprimer', $vide->id);
    expect(Tournoi::whereKey($vide->id)->exists())->toBeFalse();
});

test('liste des tournois : filtre par statut et compteurs', function () {
    Livewire::actingAs($this->admin)->test(ListeTournois::class)
        ->assertSee($this->toumodi->nom)
        ->call('filtrer', 'termine')
        ->assertDontSee($this->toumodi->nom);
});
