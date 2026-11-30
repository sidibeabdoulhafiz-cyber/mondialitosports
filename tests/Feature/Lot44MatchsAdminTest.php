<?php

use App\Filament\Resources\Fixtures\Pages\FeuilleMatch;
use App\Filament\Resources\Fixtures\Pages\ListFixtures;
use App\Models\Classement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->actingAs($this->admin = User::where('role', 'admin')->firstOrFail());
    $this->t = Tournoi::create(['nom' => 'Coupe 44', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDays(30),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'en_cours']);
    $this->phase = Phase::create(['tournoi_id' => $this->t->id, 'nom' => 'Phase de groupes', 'type' => 'groupes', 'ordre' => 1, 'type_croisement' => 'tirage', 'statut' => 'en_cours']);
    $this->poule = Poule::create(['tournoi_id' => $this->t->id, 'phase_id' => $this->phase->id, 'nom' => 'Poule A']);
    $this->equipes = collect(range(1, 4))->map(function ($i) {
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $this->t->id, 'poule_id' => $this->poule->id, 'nom' => 'Équipe '.$i, 'statut' => 'approuve'])->save();

        return $e;
    });
    $this->match = fn ($a, $b, array $plus = []) => Fixture::create(array_merge(['tournoi_id' => $this->t->id, 'phase_id' => $this->phase->id, 'poule_id' => $this->poule->id,
        'equipe_domicile_id' => $this->equipes[$a]->id, 'equipe_exterieur_id' => $this->equipes[$b]->id, 'statut' => 'planifie'], $plus));
});

test('poule : jamais plus d’équipes que le règlement, même depuis l’administration', function () {
    $e = new Equipe;
    $e->forceFill(['tournoi_id' => $this->t->id, 'nom' => 'Équipe 5', 'statut' => 'approuve'])->save();
    expect(fn () => $e->update(['poule_id' => $this->poule->id]))->toThrow(ValidationException::class);
    expect(Equipe::where('poule_id', $this->poule->id)->count())->toBe(4);

    // Page « Poules et tirage » : ajout refusé avec un message
    Livewire::test(\App\Filament\Pages\Poules::class)->set('tournoiId', $this->t->id)
        ->callAction('placer', ['equipe_id' => $e->id], ['poule' => $this->poule->id]);
    expect($e->fresh()->poule_id)->toBeNull();
});

test('forfait : l’équipe forfait perd 3-0, classement à jour ; double forfait = deux défaites, vainqueur facultatif', function () {
    $f = ($this->match)(0, 1);
    Livewire::test(FeuilleMatch::class, ['record' => $f->id])->callAction('forfait', ['qui' => 'exterieur'])->assertHasNoActionErrors();
    $f->refresh();
    expect([$f->score_domicile, $f->score_exterieur, $f->statut->value, $f->vainqueurId()])->toBe([3, 0, 'termine', (int) $this->equipes[0]->id])
        ->and($f->texteForfait())->toBe('Forfait de Équipe 2');
    expect(Classement::where('equipe_id', $this->equipes[0]->id)->value('points'))->toBe(3);

    $g = ($this->match)(2, 3);
    Livewire::test(FeuilleMatch::class, ['record' => $g->id])->callAction('forfait', ['qui' => 'double'])->assertHasNoActionErrors();
    expect(Classement::whereIn('equipe_id', [$this->equipes[2]->id, $this->equipes[3]->id])->pluck('points')->all())->toBe([0, 0])
        ->and(Classement::where('equipe_id', $this->equipes[2]->id)->value('defaite'))->toBe(1);
    // Annuler puis double forfait avec vainqueur désigné
    Livewire::test(FeuilleMatch::class, ['record' => $g->id])->callAction('annulerForfait');
    expect($g->fresh()->forfait)->toBeNull()->and($g->fresh()->statut->value)->toBe('planifie');
    Livewire::test(FeuilleMatch::class, ['record' => $g->id])->callAction('forfait', ['qui' => 'double', 'vainqueur' => $this->equipes[3]->id]);
    expect(Classement::where('equipe_id', $this->equipes[3]->id)->value('points'))->toBe(3);

    // Affiché sur le site
    $this->get(route('tournois.match', [$this->t, $f->id]))->assertSee('Forfait de Équipe 2');
});

test('forfait dans un match qui exige un vainqueur : vainqueur obligatoire en cas de double forfait', function () {
    $finale = Phase::create(['tournoi_id' => $this->t->id, 'nom' => 'Finale', 'type' => 'finale', 'ordre' => 9, 'type_croisement' => 'libre', 'statut' => 'en_cours']);
    $f = Fixture::create(['tournoi_id' => $this->t->id, 'phase_id' => $finale->id, 'equipe_domicile_id' => $this->equipes[0]->id, 'equipe_exterieur_id' => $this->equipes[1]->id, 'statut' => 'planifie']);
    Livewire::test(FeuilleMatch::class, ['record' => $f->id])->callAction('forfait', ['qui' => 'double'])->assertHasActionErrors(['vainqueur']);
    expect($f->fresh()->forfait)->toBeNull();
});

test('matchs privés : masqués du site (listes et fiche), visibles de l’administration', function () {
    $public = ($this->match)(0, 1, ['date_planifie' => now()->addDay()]);
    $prive = ($this->match)(2, 3, ['est_publie' => false]);
    $this->t->update(['statut' => 'en_cours']);
    auth()->logout();
    $this->get(route('tournois.matchs', $this->t))->assertOk()->assertSee('Équipe 1')->assertDontSee('Équipe 3');
    $this->get(route('tournois.match', [$this->t, $prive->id]))->assertNotFound();
    $this->actingAs($this->admin)->get(route('tournois.match', [$this->t, $prive->id]))->assertOk();
});

test('administration : rendre privés les matchs sans date, puis programmation en masse (jours et heures), suppression', function () {
    \App\Support\TournoiCourant::definir($this->t->id);
    $matchs = collect([[0, 1], [2, 3], [0, 2], [1, 3], [0, 3], [1, 2]])->map(fn ($p) => ($this->match)(...$p));

    Livewire::test(ListFixtures::class)->callAction('masquerSansDate');
    expect(Fixture::where('tournoi_id', $this->t->id)->where('est_publie', false)->count())->toBe(6);

    // Samedi et dimanche, 15:00 et 17:00 : 2 matchs par jour, jamais deux fois la même équipe le même jour
    $samedi = now()->next(\Carbon\Carbon::SATURDAY)->toDateString();
    Livewire::test(ListFixtures::class)->callAction('programmerSansDate', [
        'du' => $samedi, 'au' => \Carbon\Carbon::parse($samedi)->addDays(8)->toDateString(), 'jours' => [6, 7], 'heures' => ['15:00', '17:00'], 'terrain' => 'Stade municipal', 'un_par_jour' => true,
    ])->assertHasNoActionErrors();
    $prog = Fixture::where('tournoi_id', $this->t->id)->orderBy('date_planifie')->get();
    expect($prog->whereNull('date_planifie'))->toHaveCount(0)
        ->and($prog->pluck('date_planifie')->map->isoWeekday()->unique()->sort()->values()->all())->toBe([6, 7])
        ->and($prog->pluck('date_planifie')->map->format('H:i')->unique()->sort()->values()->all())->toBe(['15:00', '17:00'])
        ->and($prog->first()->terrain)->toBe('Stade municipal');
    foreach ($prog->groupBy(fn ($f) => $f->date_planifie->toDateString()) as $jour) {
        $ids = $jour->flatMap(fn ($f) => [$f->equipe_domicile_id, $f->equipe_exterieur_id]);
        expect($ids->count())->toBe($ids->unique()->count());
    }

    // Publier et supprimer en masse
    Livewire::test(ListFixtures::class)->callTableBulkAction('publier', $prog->take(2));
    expect(Fixture::where('tournoi_id', $this->t->id)->where('est_publie', true)->count())->toBe(2);
    Livewire::test(ListFixtures::class)->callTableBulkAction('delete', $prog->take(2));
    expect(Fixture::where('tournoi_id', $this->t->id)->count())->toBe(4);
});

test('nom du tour à la place du numéro de match', function () {
    $demi = Phase::create(['tournoi_id' => $this->t->id, 'nom' => 'Demi-finales', 'type' => 'demi_finale', 'ordre' => 8, 'type_croisement' => 'libre', 'statut' => 'en_cours']);
    $a = Fixture::create(['tournoi_id' => $this->t->id, 'phase_id' => $demi->id, 'equipe_domicile_id' => $this->equipes[0]->id, 'equipe_exterieur_id' => $this->equipes[1]->id, 'statut' => 'planifie', 'num_match' => '13']);
    $b = Fixture::create(['tournoi_id' => $this->t->id, 'phase_id' => $demi->id, 'equipe_domicile_id' => $this->equipes[2]->id, 'equipe_exterieur_id' => $this->equipes[3]->id, 'statut' => 'planifie', 'num_match' => '14']);
    expect($a->libelleTour())->toBe('1re demi-finale')->and($b->libelleTour())->toBe('2e demi-finale');
    $this->get(route('tournois.match', [$this->t, $b->id]))->assertSee('2e demi-finale')->assertDontSee('match n° 14');
});
