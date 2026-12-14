<?php

use App\Filament\Resources\Equipes\Pages\ListEquipes;
use App\Livewire\Compte\Effectif;
use App\Livewire\Compte\LicencesEquipe;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->president = User::factory()->create(['role' => 'president']);
    $this->equipe = Equipe::where('tournoi_id', $this->tournoi->id)->where('statut', 'approuve')->has('joueurs', '>=', 3)->firstOrFail();
    $this->equipe->update(['president_id' => $this->president->id]);
    $this->admin = User::where('role', 'admin')->firstOrFail();
});

test('tournoi ouvert ou en cours : le président modifie son effectif', function () {
    $this->tournoi->update(['statut' => 'en_cours']);
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->set('prenom', 'Ibrahim')->set('nom', 'Touré')->call('enregistrer')->assertHasNoErrors();
    expect(Joueur::where('equipe_id', $this->equipe->id)->where('nom', 'Touré')->exists())->toBeTrue();
});

test('tournoi fermé (brouillon, terminé, annulé) : lecture seule avec un message clair', function (string $statut) {
    $this->tournoi->update(['statut' => $statut]);
    $this->actingAs($this->president)->get(route('compte.effectif', $this->equipe))->assertOk()
        ->assertSee('Tournoi fermé : modifications impossibles')->assertSee('Faire une demande exceptionnelle');

    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->assertHasErrors(['verrou']);
    $j = Joueur::where('equipe_id', $this->equipe->id)->first();
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('modifier', $j->id)->assertHasErrors(['verrou']);
    Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])
        ->call('attribuer', $j->id)->assertHasErrors(['verrou']);

    // Même en contournant l'interface, le service refuse.
    expect(fn () => app(\App\Services\EffectifService::class)->ajouter($this->president, $this->equipe->fresh(), ['nom' => 'X', 'prenom' => 'Y']))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
})->with(['brouillon', 'termine', 'annule']);

test('demande exceptionnelle : envoyée par le président, accordée par la modération pour une durée limitée', function () {
    $this->tournoi->update(['statut' => 'termine']);
    $c = Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe]);
    $c->set('motifDeverrouillage', 'court')->call('demanderDeverrouillage')->assertHasErrors(['motifDeverrouillage']);
    $c->set('motifDeverrouillage', 'Corriger la date de naissance de mon gardien')->call('demanderDeverrouillage')->assertHasNoErrors();
    expect($this->equipe->fresh()->deverrouillage_demande_at)->not->toBeNull();

    $this->actingAs($this->admin);
    expect(\App\Filament\Resources\Equipes\EquipeResource::getNavigationBadge())->not->toBeNull();
    Livewire::test(ListEquipes::class)->filterTable('tournoi_id', $this->tournoi->id)->callTableAction('accorderModif', $this->equipe, ['jours' => 3]);
    $e = $this->equipe->fresh();
    expect($e->estDeverrouillee())->toBeTrue()->and($e->estVerrouillee())->toBeFalse()->and($e->deverrouillage_demande_at)->toBeNull();

    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $e])
        ->call('nouveau')->set('prenom', 'Awa')->set('nom', 'Koné')->call('enregistrer')->assertHasNoErrors();

    $this->travel(4)->days();
    expect($e->fresh()->estVerrouillee())->toBeTrue();
});
