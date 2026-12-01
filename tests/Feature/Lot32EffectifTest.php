<?php

use App\Enums\StatutEquipe;
use App\Filament\Resources\Equipes\Pages\ListEquipes;
use App\Filament\Resources\Joueurs\Pages\ListJoueurs;
use App\Filament\Resources\Utilisateurs\Pages\ListUtilisateurs;
use App\Livewire\Compte\Effectif;
use App\Livewire\Compte\MonEspace;
use App\Livewire\Tournoi\Licences;
use App\Models\But;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Licence;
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
    $this->autre = Equipe::where('tournoi_id', $this->tournoi->id)->where('statut', 'approuve')->whereKeyNot($this->equipe->id)->has('joueurs')->firstOrFail();
    $this->admin = User::where('role', 'admin')->firstOrFail();
});

test('inscription du compte : la case président dépose une demande, le compte reste spectateur', function () {
    $this->post(route('register.store'), [
        'name' => 'Koffi Yao', 'email' => 'koffi@example.com', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1',
        'je_suis_president' => '1',
    ]);
    $u = User::where('email', 'koffi@example.com')->firstOrFail();
    expect($u->role->value)->toBe('spectateur')->and($u->demande_president)->toBeTrue()->and($u->demandePresidenceEnCours())->toBeTrue();
});

test('spectateur : pas de rubrique équipe, demande depuis son espace, acceptée par l’administration', function () {
    $s = User::factory()->create();
    $this->actingAs($s)->get(route('compte'))->assertOk()->assertSee('Vous êtes président d’une équipe ?')->assertDontSee('Mon équipe et licences');
    $this->actingAs($s)->get(route('compte.equipes'))->assertRedirect(route('compte'));

    Livewire::actingAs($s)->test(MonEspace::class)->call('demanderPresidence');
    expect($s->fresh()->demande_president)->toBeTrue();
    $this->actingAs($s)->get(route('compte'))->assertSee('Demande de présidence en cours');

    // L'administration voit la demande (pastille) et l'accepte
    $this->actingAs($this->admin);
    expect(\App\Filament\Resources\Utilisateurs\UtilisateurResource::getNavigationBadge())->toBe('1');
    Livewire::test(ListUtilisateurs::class)->callTableAction('accepterPresident', $s);
    $s->refresh();
    expect($s->role->value)->toBe('president')->and($s->demande_president)->toBeFalse();
    $this->actingAs($s)->get(route('compte'))->assertSee('Mon équipe et licences')->assertDontSee('Vous êtes président d’une équipe ?');
});

test('effectif : le président voit, ajoute et corrige ses joueurs ; il ne peut pas gérer une autre équipe', function () {
    $this->actingAs($this->president)->get(route('compte.effectif', $this->equipe))->assertOk()
        ->assertSee('Les règles de l’effectif')->assertSee('Vous ne pouvez pas supprimer un joueur')
        ->assertSee(Joueur::where('equipe_id', $this->equipe->id)->first()->nom);
    $this->actingAs($this->president)->get(route('compte.effectif', $this->autre))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('compte.effectif', $this->equipe))->assertForbidden();

    $c = Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->set('prenom', 'Ibrahim')->set('nom', 'Touré')->set('dorsard', '88')->call('enregistrer')->assertHasNoErrors();
    $j = Joueur::where('equipe_id', $this->equipe->id)->where('nom', 'Touré')->firstOrFail();

    $c->call('modifier', $j->id)->set('nom', 'Touré Junior')->call('enregistrer')->assertHasNoErrors();
    expect($j->fresh()->nom)->toBe('Touré Junior');
});

test('plafond de joueurs fixé par le tournoi', function () {
    $actifs = Joueur::where('equipe_id', $this->equipe->id)->actifs()->count();
    $this->tournoi->update(['max_joueurs_equipe' => $actifs]);
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->set('prenom', 'Moussa')->set('nom', 'Diallo')->call('enregistrer')->assertHasErrors(['nom']);
    expect(Joueur::where('equipe_id', $this->equipe->id)->actifs()->count())->toBe($actifs);
});

test('mercenaire : refusé si son équipe est en lice, accepté si elle est disqualifiée', function () {
    $j = Joueur::where('equipe_id', $this->autre->id)->firstOrFail();
    $j->update(['date_naissance' => '2000-05-01']);
    $ajouter = fn () => Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->set('prenom', mb_strtoupper($j->prenom))->set('nom', ' '.$j->nom.' ')->set('date_naissance', '2000-05-01')->call('enregistrer');

    $ajouter()->assertHasErrors(['nom'])->assertSee($this->autre->nom);

    // Même nom mais date de naissance différente : une autre personne, acceptée
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->set('prenom', $j->prenom)->set('nom', $j->nom)->set('date_naissance', '1995-01-01')->call('enregistrer')->assertHasNoErrors();

    $this->actingAs($this->admin);
    Livewire::test(ListEquipes::class)->callTableAction('disqualifier', $this->autre);
    expect($this->autre->fresh()->statut)->toBe(StatutEquipe::Disqualifiee);

    $ajouter()->assertHasNoErrors();
    expect(Joueur::where('equipe_id', $this->equipe->id)->where('nom', $j->nom)->count())->toBe(2);
});

test('retrait : demandé par le président avec motif, accepté par l’administration (supprimé ou désactivé)', function () {
    [$sans, $avec] = Joueur::where('equipe_id', $this->equipe->id)->orderBy('id')->take(2)->get()->all();
    But::where('joueur_id', $sans->id)->delete();
    \App\Models\Carton::where('joueur_id', $sans->id)->delete();
    Licence::genererPourTournoi($this->tournoi);

    $c = Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe]);
    $c->call('demanderRetrait', $sans->id)->set('motif', 'abc')->call('envoyerRetrait')->assertHasErrors(['motif']);
    $c->call('demanderRetrait', $sans->id)->set('motif', 'A quitté l’équipe')->call('envoyerRetrait')->assertHasNoErrors();
    expect($sans->fresh()->retrait_demande_at)->not->toBeNull();

    $this->actingAs($this->admin);
    expect(\App\Filament\Resources\Joueurs\JoueurResource::getNavigationBadge())->toBe('1');
    Livewire::test(ListJoueurs::class)->callTableAction('accepterRetrait', $sans);
    expect(Joueur::find($sans->id))->toBeNull();

    // Joueur avec historique (un but) : désactivé, licence suspendue
    $f = \App\Models\Fixture::where('tournoi_id', $this->tournoi->id)->firstOrFail();
    But::forceCreate(['fixture_id' => $f->id, 'joueur_id' => $avec->id, 'equipe_id' => $this->equipe->id, 'minute' => 10, 'type' => 'normal']);
    app(\App\Services\EffectifService::class)->demanderRetrait($this->president, $avec, 'Blessé pour la saison');
    Livewire::test(ListJoueurs::class)->callTableAction('accepterRetrait', $avec);
    $avec->refresh();
    expect((bool) $avec->est_actif)->toBeFalse()
        ->and(Licence::where('joueur_id', $avec->id)->first()?->statut->value)->toBe('suspendu');
});

test('retrait refusé : le joueur reste et le président voit la réponse', function () {
    $j = Joueur::where('equipe_id', $this->equipe->id)->firstOrFail();
    app(\App\Services\EffectifService::class)->demanderRetrait($this->president, $j, 'Ne vient plus aux matchs');
    $this->actingAs($this->admin);
    Livewire::test(ListJoueurs::class)->callTableAction('refuserRetrait', $j, ['reponse' => 'Il reste inscrit jusqu’à la fin.']);
    expect(Joueur::find($j->id)?->retrait_demande_at)->toBeNull();
    $this->actingAs($this->president)->get(route('compte.effectif', $this->equipe))->assertSee('Il reste inscrit jusqu’à la fin.');
});

test('licences payantes : plafond par équipe contrôlé à l’achat', function () {
    Licence::where('tournoi_id', $this->tournoi->id)->delete();
    $this->tournoi->update(['licences_gratuites' => 1, 'prix_licence' => 2000, 'licences_supplementaires_max' => 1]);
    $ids = Joueur::where('equipe_id', $this->equipe->id)->actifs()->orderBy('id')->take(3)->pluck('id')->all();

    // 3 joueurs : 1 offerte + 2 payantes, mais une seule payante autorisée
    Livewire::actingAs($this->president)->test(\App\Livewire\Compte\LicencesEquipe::class, ['equipe' => $this->equipe])
        ->set('choix', $ids)->call('obtenir')->assertHasErrors(['choix']);
    expect(Licence::where('equipe_id', $this->equipe->id)->count())->toBe(0);

    Livewire::actingAs($this->president)->test(\App\Livewire\Compte\LicencesEquipe::class, ['equipe' => $this->equipe])
        ->set('choix', array_slice($ids, 0, 2))->call('obtenir')->assertHasNoErrors();
    expect(Licence::payantesRestantes($this->equipe, $this->tournoi))->toBe(0);
});
