<?php

use App\Filament\Pages\PhasesFinales;
use App\Filament\Pages\Poules;
use App\Filament\Resources\Equipes\Pages\ListEquipes;
use App\Filament\Resources\Fixtures\Pages\FeuilleMatch;
use App\Filament\Resources\Fixtures\Pages\ListFixtures;
use App\Filament\Resources\OffresBillets\Pages\CreateOffreBillet;
use App\Filament\Resources\Tournois\Pages\EditTournoi;
use App\Filament\Resources\Tournois\Pages\ListTournois;
use App\Filament\Resources\Tournois\Pages\ViewTournoi;
use App\Models\Classement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Models\User;
use App\Support\TournoiCourant;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->actingAs($this->admin);
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->poule = Poule::where('tournoi_id', $this->tournoi->id)->has('equipes', '>=', 2)->firstOrFail();
    [$this->dom, $this->ext] = $this->poule->equipes()->take(2)->get()->all();
    $this->match = Fixture::create([
        'tournoi_id' => $this->tournoi->id, 'phase_id' => Fixture::where('poule_id', $this->poule->id)->value('phase_id'),
        'poule_id' => $this->poule->id, 'equipe_domicile_id' => $this->dom->id, 'equipe_exterieur_id' => $this->ext->id,
        'date_planifie' => now(), 'statut' => 'planifie', 'num_match' => '999',
    ]);
    $this->ligne = fn ($e) => Classement::where('poule_id', $this->poule->id)->where('equipe_id', $e->id)->first();
});

test('feuille de match : un but met à jour le score, le classement suit quand le match se termine', function () {
    $avant = ($this->ligne)($this->dom);
    $buteur = Joueur::where('equipe_id', $this->dom->id)->firstOrFail();

    Livewire::test(FeuilleMatch::class, ['record' => $this->match->id])
        ->assertSee($buteur->nom)
        ->callAction(TestAction::make('but')->arguments(['joueur' => $buteur->id]), data: ['type' => 'normal'])
        ->assertHasNoActionErrors();

    $m = $this->match->fresh();
    expect([$m->score_domicile, $m->score_exterieur])->toBe([1, 0])
        ->and($m->buts()->first()->minute)->toBeNull();        // aucune minute inventée

    Livewire::test(ListFixtures::class, ['activeTab' => 'tous'])
        ->callAction(TestAction::make('terminer')->table($m));

    $apres = ($this->ligne)($this->dom);
    expect($apres->joue)->toBe($avant->joue + 1)->and($apres->points)->toBe($avant->points + 3);
});

test('feuille de match : un contre son camp compte pour l’adversaire, et se retire', function () {
    $joueur = Joueur::where('equipe_id', $this->dom->id)->firstOrFail();
    Livewire::test(FeuilleMatch::class, ['record' => $this->match->id])
        ->callAction(TestAction::make('but')->arguments(['joueur' => $joueur->id]), data: ['type' => 'csc', 'minute' => 12]);
    expect([$this->match->fresh()->score_domicile, $this->match->fresh()->score_exterieur])->toBe([0, 1]);

    $but = $this->match->buts()->firstOrFail();
    Livewire::test(FeuilleMatch::class, ['record' => $this->match->id])
        ->callAction(TestAction::make('retirerBut')->arguments(['but' => $but->id]));
    expect($this->match->buts()->count())->toBe(0)->and($this->match->fresh()->score_exterieur)->toBe(0);
});

test('un 0-0 passé à « terminé » compte au classement', function () {
    $avant = ($this->ligne)($this->ext);
    $this->match->update(['score_domicile' => 0, 'score_exterieur' => 0]);
    $this->match->changerStatut('termine');

    $apres = ($this->ligne)($this->ext);
    expect($apres->joue)->toBe($avant->joue + 1)->and($apres->nul)->toBe($avant->nul + 1);
});

test('feuille de match : un joueur d’une autre équipe ne peut pas marquer dans ce match', function () {
    $intrus = Joueur::whereNotIn('equipe_id', [$this->dom->id, $this->ext->id])->firstOrFail();
    try {
        Livewire::test(FeuilleMatch::class, ['record' => $this->match->id])
            ->callAction(TestAction::make('but')->arguments(['joueur' => $intrus->id]), data: ['type' => 'normal']);
    } catch (\Throwable) {
        // refus attendu (404)
    }
    expect($this->match->buts()->count())->toBe(0);
});

test('phases finales : « Supprimer la phase finale » garde la phase de groupes', function () {
    expect($this->tournoi->croisements()->exists())->toBeTrue();
    Livewire::withQueryParams(['tournoi' => $this->tournoi->id])->test(PhasesFinales::class)
        ->callAction('supprimer');
    expect($this->tournoi->croisements()->exists())->toBeFalse()
        ->and($this->tournoi->phases()->where('type', 'groupes')->exists())->toBeTrue();
});

test('la page Poules affiche tout de suite les poules du tournoi en cours de gestion', function () {
    TournoiCourant::definir($this->tournoi->id);
    Livewire::test(Poules::class)->assertSet('tournoiId', $this->tournoi->id)->assertSee('Poule A');
});

test('vue d’ensemble du tournoi : étapes, et ouverture qui en fait le tournoi de travail', function () {
    Livewire::test(ViewTournoi::class, ['record' => $this->tournoi->id])->assertSee('Étape actuelle');
    expect(TournoiCourant::id())->toBe($this->tournoi->id);
});

test('inscriptions : valider une équipe depuis la liste', function () {
    $e = Equipe::create(['tournoi_id' => $this->tournoi->id, 'ville_id' => $this->tournoi->ville_id, 'nom' => 'Nouvelle équipe', 'statut' => 'en_attente']);
    TournoiCourant::definir($this->tournoi->id);
    Livewire::test(ListEquipes::class, ['activeTab' => 'a_valider'])
        ->assertCanSeeTableRecords([$e])
        ->callAction(TestAction::make('inscrire')->table($e));
    expect($e->fresh()->statut->value)->toBe('approuve');
});

test('statut « annulé » : le tournoi disparaît du site sans erreur, puis peut repasser en brouillon', function () {
    $kog = Tournoi::create(['nom' => 'Challenge test', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(),
        'max_equipe_poule' => 4, 'statut' => 'ouvert']);
    Livewire::test(ListTournois::class, ['activeTab' => 'tous'])->callAction(TestAction::make('annuler')->table($kog));
    expect($kog->fresh()->statut->value)->toBe('annule');

    Livewire::test(ListTournois::class, ['activeTab' => 'tous'])->assertOk();
    Livewire::test(EditTournoi::class, ['record' => $kog->id])->assertOk();
    auth()->logout();
    $this->get('/tournois')->assertOk()->assertDontSee('Challenge test');
    $this->get('/tournois/'.$kog->slug)->assertNotFound();
    $this->get('/')->assertOk();
});

test('modifier un tournoi : enregistrer le formulaire', function () {
    Livewire::test(EditTournoi::class, ['record' => $this->tournoi->id])
        ->fillForm(['nom' => 'Mondialito Toumodi 2026 – édition test'])
        ->call('save')->assertHasNoFormErrors();
    expect($this->tournoi->fresh()->nom)->toBe('Mondialito Toumodi 2026 – édition test');
});

test('billetterie : les matchs du tournoi choisi sont proposés dans le formulaire', function () {
    Livewire::test(CreateOffreBillet::class)
        ->fillForm(['tournoi_id' => $this->tournoi->id])
        ->assertFormFieldExists('fixture_id', fn (\Filament\Forms\Components\Select $champ) => collect($champ->getOptions())
            ->contains(fn ($libelle) => str_contains($libelle, $this->dom->nom)));
});
