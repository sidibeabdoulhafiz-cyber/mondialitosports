<?php

use App\Filament\Pages\PhasesFinales;
use App\Models\Croisement;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\User;
use App\Services\PhaseFinaleService;
use App\Services\TableauPersonnalise;
use App\Support\SchemaTournoi;
use Livewire\Livewire;

require_once __DIR__.'/Lot36TabCroisementsTest.php';

test('tableau défini : vérification de la configuration', function () {
    expect(TableauPersonnalise::erreurs(TableauPersonnalise::MODELE_4_POULES))->toBe([])
        ->and(TableauPersonnalise::erreurs(['premier' => '1A-2B, 1A-2A', 'suivants' => []]))->not->toBe([])
        ->and(TableauPersonnalise::erreurs(['premier' => '1A-2B, 1B-2A, 1C-2D', 'suivants' => []]))->not->toBe([])
        ->and(TableauPersonnalise::erreurs(['premier' => '1A-2B, 1B-2A, 1C-2D, 1D-2C', 'suivants' => ['1-2, 1-4']]))->not->toBe([])
        ->and(TableauPersonnalise::paires('QF1-QF3, QF2-QF4'))->toBe([[1, 3], [2, 4]]);
});

test('croisements des quarts : QF1 1er A–2e B… puis DF1 = vainqueur QF1 contre vainqueur QF3, brouillon avant publication', function () {
    $this->seed();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $t = tournoi36(4);
    $t->update(['systeme_croisement' => 'personnalise', 'tableau_final' => TableauPersonnalise::MODELE_4_POULES]);

    // Schéma public et du back-office
    $s = SchemaTournoi::pour($t->fresh());
    expect(array_map(fn ($m) => $m['libelle'].' '.$m['a'].' - '.$m['b'], $s['tours'][0]['matchs']))
        ->toBe(['QF1 1er A - 2e B', 'QF2 1er B - 2e A', 'QF3 1er C - 2e D', 'QF4 1er D - 2e C'])
        ->and(array_map(fn ($m) => $m['a'].' - '.$m['b'], $s['tours'][1]['matchs']))->toBe(['Vainqueur QF1 - Vainqueur QF3', 'Vainqueur QF2 - Vainqueur QF4']);

    $page = Livewire::test(PhasesFinales::class)->set('tournoiId', $t->id)->assertSee('Schéma des croisements')
        ->callAction('croisements', ['type' => 'personnalise'])->assertHasNoActionErrors();
    $quarts = Croisement::where('tournoi_id', $t->id)->orderBy('position_croisement')->with(['equipe1', 'equipe2'])->get();
    expect($quarts->map(fn ($c) => $c->equipe1->nom.' - '.$c->equipe2->nom)->all())->toBe(['1e A - 2e B', '1e B - 2e A', '1e C - 2e D', '1e D - 2e C']);

    // Brouillon : invisible sur le site, puis supprimable
    $phase = Phase::where('tournoi_id', $t->id)->where('type', 'quart_finale')->first();
    expect($phase->regles['brouillon'])->toBeTrue()->and(Fixture::publics()->where('phase_id', $phase->id)->count())->toBe(0);
    // (les équipes figurent dans les données pour Google ; on regarde la page visible)
    $visible = preg_replace('#<script\b[^>]*>.*?</script>#s', '', $this->get(route('tournois.phase-finale', $t))->assertOk()->getContent());
    expect($visible)->not->toContain('1e A');
    $page->callAction('supprimerBrouillonTableau');
    expect(Phase::find($phase->id))->toBeNull()->and(Croisement::where('tournoi_id', $t->id)->count())->toBe(0);

    // On recommence, on publie
    $page->callAction('croisements', ['type' => 'personnalise'])->callAction('publierTableau');
    $phase = Phase::where('tournoi_id', $t->id)->where('type', 'quart_finale')->first();
    expect($phase->regles['brouillon'] ?? false)->toBeFalse()->and(Fixture::publics()->where('phase_id', $phase->id)->count())->toBe(4);

    // Les 1ers gagnent leur quart ; demi-finales selon « 1-3, 2-4 »
    foreach (Croisement::where('phase_id', $phase->id)->get() as $c) {
        $c->fixture->update(['statut' => 'termine', 'score_domicile' => 2, 'score_exterieur' => 0]);
    }
    app(PhaseFinaleService::class)->determinerVainqueurs($phase);
    [$ok] = app(PhaseFinaleService::class)->genererTourSuivant($t->fresh());
    expect($ok)->toBeTrue();
    $demis = Croisement::whereHas('phase', fn ($q) => $q->where('type', 'demi_finale'))->where('tournoi_id', $t->id)->orderBy('position_croisement')->with(['equipe1', 'equipe2'])->get();
    expect($demis->map(fn ($c) => $c->equipe1->nom.' - '.$c->equipe2->nom)->all())->toBe(['1e A - 1e C', '1e B - 1e D']);
});
