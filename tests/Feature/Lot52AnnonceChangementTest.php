<?php

use App\Filament\Resources\Fixtures\Pages\EditFixture;
use App\Filament\Resources\Tournois\Pages\EditTournoi;
use App\Models\Actualite;
use App\Models\Annonce;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $this->t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->f = Fixture::where('tournoi_id', $this->t->id)->where('statut', 'planifie')->whereNotNull('date_planifie')->with(['equipeDomicile', 'equipeExterieur'])->firstOrFail();
});

test('match : nouvelle date → la fenêtre s’ouvre, déjà rédigée ; « Oui » publie une actualité liée avec image par défaut', function () {
    $ancienne = $this->f->date_planifie->copy();
    $nouvelle = $ancienne->copy()->addDays(2);
    $page = Livewire::test(EditFixture::class, ['record' => $this->f->getRouteKey()])
        ->fillForm(['date_planifie' => $nouvelle->format('Y-m-d H:i:s'), 'motif_report' => 'Terrain impraticable'])
        ->call('save')->assertHasNoFormErrors()
        ->assertActionMounted('annoncerChangement')
        ->assertSchemaStateSet([
            'type' => 'actualite', 'statut' => 'publie',
            'titre' => 'Changement de date – '.$this->f->equipeDomicile->nom.' – '.$this->f->equipeExterieur->nom,
        ], 'mountedActionSchema0');
    $texte = $page->get('mountedActions.0.data.texte');
    expect($texte)->toContain('initialement prévu le '.$ancienne->translatedFormat('l j F'))->toContain('est reporté au '.$nouvelle->translatedFormat('l j F'))
        ->toContain('Motif : Terrain impraticable.')->toEndWith('Merci de prendre note.');

    $page->callMountedAction()->assertNotified();
    $a = Actualite::latest('id')->firstOrFail();
    expect($a->fixture_id)->toBe($this->f->id)->and($a->tournoi_id)->toBe($this->t->id)->and($a->est_publie)->toBeTrue()
        ->and($a->image)->toStartWith('actualites/info-')->and(is_file(storage_path('app/public/'.$a->image)))->toBeTrue();
    $this->get(route('actualites.show', $a->slug))->assertOk()->assertSee('est reporté au');
    // visible sur la page du match et l'accueil du tournoi
    $this->get(route('tournois.match', [$this->t, $this->f]))->assertSee('Information sur ce match')->assertSee($a->titre);
    $this->get(route('tournois.show', $this->t))->assertSee('Information du tournoi')->assertSee($a->titre);
});

test('« Non, passer » : aucune annonce ; enregistrer sans changement : pas de fenêtre', function () {
    $avant = [Actualite::count(), Annonce::count()];
    Livewire::test(EditFixture::class, ['record' => $this->f->getRouteKey()])
        ->fillForm(['terrain' => 'Terrain de Kokumbo (nouveau)'])->call('save')
        ->assertActionMounted('annoncerChangement')->assertSet('annoncePreparee.sujet', 'Changement de lieu')
        ->unmountAction();
    expect([Actualite::count(), Annonce::count()])->toBe($avant);

    Livewire::test(EditFixture::class, ['record' => $this->f->getRouteKey()])->call('save')->assertActionNotMounted('annoncerChangement');
});

test('tournoi : dates changées → annonce (encart) en brouillon, liée au tournoi, visible seulement une fois publiée', function () {
    $debut = $this->t->date_debut->copy()->addWeek();
    $page = Livewire::test(EditTournoi::class, ['record' => $this->t->getRouteKey()])
        ->fillForm(['date_debut' => $debut->toDateString(), 'date_fin' => $this->t->date_fin->copy()->addWeek()->toDateString()])
        ->call('save')->assertHasNoFormErrors()->assertActionMounted('annoncerChangement');
    expect($page->get('mountedActions.0.data.texte'))->toStartWith('Le tournoi '.$this->t->nom.' initialement prévu du')->toContain('est reporté du');

    $page->setActionData(['type' => 'annonce', 'statut' => 'brouillon'])->callMountedAction();
    $an = Annonce::latest('id')->firstOrFail();
    expect($an->tournoi_id)->toBe($this->t->id)->and($an->est_active)->toBeFalse()->and($an->lien)->toBe(route('tournois.show', $this->t))
        ->and($an->emplacements)->toBe(['tournoi', 'accueil'])->and($an->image)->not->toBeNull();

    $an->update(['est_active' => true]);
    $this->get(route('tournois.show', $this->t))->assertSee($an->titre);
    // jamais sur les pages d'un autre tournoi
    $autre = Tournoi::whereKeyNot($this->t->id)->get()->first(fn ($x) => $x->estPublic());
    if ($autre) {
        $this->get(route('tournois.show', $autre))->assertDontSee($an->titre);
    }
});
