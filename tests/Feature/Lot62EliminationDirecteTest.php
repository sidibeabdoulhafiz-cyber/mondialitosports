<?php

use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\EliminationDirecteService;
use App\Services\PhaseFinaleService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->svc = app(EliminationDirecteService::class);
});

function tournoiElimination(int $n, array $tetes = []): Tournoi
{
    $t = Tournoi::create(['nom' => 'Coupe KO '.$n.' '.uniqid(), 'description' => 'x', 'date_debut' => now()->addDays(5), 'date_fin' => now()->addDays(20),
        'max_equipe' => $n, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'ouvert', 'format_competition' => 'elimination']);
    for ($i = 1; $i <= $n; $i++) {
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $t->id, 'nom' => 'Équipe '.$i, 'statut' => 'approuve', 'tete_de_serie' => $tetes[$i] ?? null])->save();
    }
    $e = new Equipe;   // une inscription non approuvée n'entre pas dans le tableau
    $e->forceFill(['tournoi_id' => $t->id, 'nom' => 'En attente', 'statut' => 'en_attente'])->save();

    return $t->fresh();
}

/** Joue tous les matchs du tour (l'équipe « domicile » gagne 1-0) puis crée le tour suivant, jusqu'au champion. */
function jouerJusquAuChampion(Tournoi $t): int
{
    $pf = app(PhaseFinaleService::class);
    $joues = 0;
    for ($tour = 0; $tour < 10; $tour++) {
        $phase = $pf->dernierePhase($t);
        foreach (Fixture::where('phase_id', $phase->id)->where('statut', 'planifie')->get() as $f) {
            $f->update(['score_domicile' => 1, 'score_exterieur' => 0, 'statut' => 'termine']);
            $joues++;
        }
        $pf->determinerVainqueurs($phase);
        [$ok, $message] = $pf->genererTourSuivant($t);
        expect($ok)->toBeTrue($message);
        if ($t->fresh()->champion_id) {
            return $joues;
        }
    }

    return -1;
}

dataset('tailles', [
    '8 équipes' => [8, 8, 0, 'quart_finale'],
    '12 équipes' => [12, 16, 4, 'huitieme_finale'],
    '16 équipes' => [16, 16, 0, 'huitieme_finale'],
    '24 équipes' => [24, 32, 8, 'seizieme_finale'],
    '32 équipes' => [32, 32, 0, 'seizieme_finale'],
    '48 équipes' => [48, 64, 16, 'trente_deuxieme_finale'],
]);

test('tableau, exemptions et tournoi joué jusqu’au champion', function (int $n, int $taille, int $exemptions, string $premier) {
    $t = tournoiElimination($n, [1 => 1, 2 => 2]);   // équipes 1 et 2 têtes de série n°1 et n°2
    $plan = $this->svc->plan($n);
    expect($plan['taille'])->toBe($taille)->and($plan['exemptions'])->toBe($exemptions)->and($plan['matchs'])->toBe($n - 1);

    $r = $this->svc->tirer($t, $this->admin);
    $t->refresh();
    $phase = $r['phase'];
    expect($phase->type->value)->toBe($premier)
        ->and(Croisement::where('phase_id', $phase->id)->count())->toBe($taille / 2)
        ->and(Croisement::where('phase_id', $phase->id)->whereNull('equipe2_id')->count())->toBe($exemptions)
        ->and($r['matchs'])->toBe($taille / 2 - $exemptions);

    // Chaque équipe approuvée apparaît exactement une fois, l'inscription en attente jamais
    $ids = Croisement::where('phase_id', $phase->id)->get()->flatMap(fn ($c) => [$c->equipe1_id, $c->equipe2_id])->filter();
    expect($ids->count())->toBe($n)->and($ids->unique()->count())->toBe($n)
        ->and($ids)->not->toContain(Equipe::where('tournoi_id', $t->id)->where('statut', 'en_attente')->value('id'));

    // Exemptions pour les meilleures têtes de série ; 1 et 2 dans des moitiés opposées du tableau
    $ordre = collect($t->tirage_tableau['ordre']);
    expect($ordre->first()['nom'])->toBe('Équipe 1')->and($ordre->get(1)['nom'])->toBe('Équipe 2');
    $exemptes = Croisement::where('phase_id', $phase->id)->whereNull('equipe2_id')->pluck('equipe1_id');
    expect($exemptes->sort()->values()->all())->toBe($ordre->take($exemptions)->pluck('equipe_id')->sort()->values()->all());
    $pos = fn ($nom) => Croisement::where('phase_id', $phase->id)->get()->first(fn ($c) => in_array(Equipe::where('nom', $nom)->where('tournoi_id', $t->id)->value('id'), [$c->equipe1_id, $c->equipe2_id]))->position_croisement;
    expect($pos('Équipe 1') <= $taille / 4)->toBeTrue()->and($pos('Équipe 2') > $taille / 4)->toBeTrue();

    // Trace du tirage
    expect($t->tirage_tableau['par'])->toBe($this->admin->name)->and($t->tirage_tableau['exemptions'])->toBe($exemptions)
        ->and($t->tirageFait())->toBeTrue();

    // Tournoi complet : n - 1 matchs joués, un champion, la tête de série 1 gagne (elle est toujours « domicile »)
    expect(jouerJusquAuChampion($t))->toBe($n - 1);
    expect($t->fresh()->champion?->nom)->toBe('Équipe 1');
})->with('tailles');

test('cas limites : 2 et 3 équipes, 1 ou 65 refusées, tirage unique, format poules intact', function () {
    expect($this->svc->plan(3))->toMatchArray(['taille' => 4, 'exemptions' => 1]);
    $t2 = tournoiElimination(2);
    $this->svc->tirer($t2, $this->admin);
    expect(Fixture::where('tournoi_id', $t2->id)->count())->toBe(1)->and(jouerJusquAuChampion($t2))->toBe(1);

    $t1 = tournoiElimination(1);
    expect(fn () => $this->svc->tirer($t1, $this->admin))->toThrow(ValidationException::class);
    expect($this->svc->plan(65)['valide'])->toBeFalse();

    $t = tournoiElimination(6);
    $this->svc->tirer($t, $this->admin);
    expect(fn () => $this->svc->tirer($t->fresh(), $this->admin))->toThrow(ValidationException::class);   // pas deux tableaux

    // Un tournoi à poules ne se tire pas comme un tableau
    $poules = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    expect($poules->estElimination())->toBeFalse();
    expect(fn () => $this->svc->tirer($poules, $this->admin))->toThrow(ValidationException::class);
    expect(fn () => $this->svc->tirer($t, User::factory()->create(['role' => 'president'])))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});

test('refaire le tableau : possible avant le premier match (motif tracé), impossible ensuite', function () {
    $t = tournoiElimination(12);
    $this->svc->tirer($t, $this->admin);
    expect(fn () => $this->svc->annuler($t->fresh(), $this->admin, ''))->toThrow(ValidationException::class);
    $this->svc->annuler($t->fresh(), $this->admin, 'Une équipe s’est retirée');
    $t->refresh();
    expect(Croisement::where('tournoi_id', $t->id)->count())->toBe(0)->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(0)
        ->and($t->tirageFait())->toBeFalse()->and($t->tirage_tableau['annulations'][0]['motif'])->toBe('Une équipe s’est retirée');

    $this->svc->tirer($t, $this->admin);
    expect($t->fresh()->tirage_tableau['annulations'])->toHaveCount(1);
    Fixture::where('tournoi_id', $t->id)->first()->update(['statut' => 'encours']);
    expect(fn () => $this->svc->annuler($t->fresh(), $this->admin, 'x'))->toThrow(ValidationException::class);
});

test('placement classique : 1-8-4-5-2-7-3-6', function () {
    expect($this->svc->positions(8))->toBe([1, 8, 4, 5, 2, 7, 3, 6])
        ->and($this->svc->positions(4))->toBe([1, 4, 2, 3]);
});

test('administration : créer un tournoi à élimination directe, fixer une tête de série, tirer le tableau', function () {
    $this->actingAs($this->admin);
    Livewire\Livewire::test(\App\Filament\Resources\Tournois\Pages\CreateTournoi::class)
        ->fillForm(['nom' => 'Coupe KO admin', 'description' => 'KO', 'type_tournoi_id' => \App\Models\TypeTournoi::first()->id,
            'ville_id' => \App\Models\Ville::first()->id, 'date_debut' => now()->addMonth()->toDateString(), 'date_fin' => now()->addMonth()->addDays(3)->toDateString(),
            'format_competition' => 'elimination', 'max_equipe' => 12])
        ->assertSee('tableau de 16 places')
        ->call('create')->assertHasNoFormErrors();
    $t = Tournoi::where('nom', 'Coupe KO admin')->firstOrFail();
    expect($t->estElimination())->toBeTrue()->and($t->max_equipe)->toBe(12);

    for ($i = 1; $i <= 12; $i++) {
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $t->id, 'nom' => 'KO '.$i, 'statut' => 'approuve', 'ville_id' => \App\Models\Ville::first()->id])->save();
    }
    $favori = Equipe::where('nom', 'KO 7')->firstOrFail();
    Livewire\Livewire::test(\App\Filament\Resources\Equipes\Pages\EditEquipe::class, ['record' => $favori->id])
        ->fillForm(['tete_de_serie' => 1])->call('save')->assertHasNoFormErrors();

    Livewire\Livewire::test(\App\Filament\Pages\PhasesFinales::class)->set('tournoiId', $t->id)
        ->assertSee('Élimination directe')->assertActionHidden('qualifies')
        ->callAction('tirerTableau')->assertNotified();
    $t->refresh();
    expect($t->tirage_tableau['ordre'][0]['nom'])->toBe('KO 7')
        ->and(Croisement::where('tournoi_id', $t->id)->where('equipe1_id', $favori->id)->value('equipe2_id'))->toBeNull();   // exemptée

    // Public : règles et tableau visibles
    $t->update(['statut' => 'en_cours']);
    $this->get(route('tournois.show', $t))->assertOk()->assertSee('Élimination directe');
});

test('page publique du tableau : les exemptions ne font pas de champion avant la finale', function () {
    $t = tournoiElimination(12, [1 => 1]);
    $t->update(['statut' => 'en_cours']);
    $this->svc->tirer($t, $this->admin);
    $this->get(route('tournois.phase-finale', $t))->assertOk()->assertSee('Exempt')->assertDontSee('Champion');
    jouerJusquAuChampion($t->fresh());
    $this->get(route('tournois.phase-finale', $t))->assertOk()->assertSee('Champion');
});
