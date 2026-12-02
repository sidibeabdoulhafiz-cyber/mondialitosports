<?php

use App\Enums\SystemeCroisement;
use App\Filament\Pages\PhasesFinales;
use App\Filament\Resources\Fixtures\Pages\FeuilleMatch;
use App\Models\Classement;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Qualification;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\PhaseFinaleService;
use App\Services\QualificationService;
use App\Services\SystemesCroisement;
use App\Support\SchemaTournoi;
use Livewire\Livewire;

/** Places abstraites : $poules poules, $parPoule qualifiés par poule, $repeches repêchés. */
function places36(int $poules, int $parPoule, int $repeches = 0): array
{
    $p = [];
    for ($r = 1; $r <= $parPoule; $r++) {
        for ($i = 0; $i < $poules; $i++) {
            $p[] = ['id' => $r.chr(65 + $i), 'poule' => chr(65 + $i), 'ordrePoule' => $i, 'rang' => $r, 'cle' => [0, 0, 0]];
        }
    }
    for ($k = 1; $k <= $repeches; $k++) {
        $p[] = ['id' => 'R'.$k, 'poule' => null, 'ordrePoule' => 99 + $k, 'rang' => $parPoule + 1, 'cle' => [0, 0, 0]];
    }

    return $p;
}

/** Tournoi avec poules, classements et qualifiés directs (2 par poule) : $n poules de 4. */
function tournoi36(int $n = 4): Tournoi
{
    $t = Tournoi::create(['nom' => 'Coupe 36', 'description' => 'Test', 'date_debut' => now(), 'date_fin' => now()->addDays(9),
        'max_equipe' => 4 * $n, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'en_cours']);
    $phase = Phase::create(['tournoi_id' => $t->id, 'nom' => 'Phase de groupes', 'type' => 'groupes', 'ordre' => 1, 'type_croisement' => 'tirage', 'statut' => 'termine']);
    for ($i = 0; $i < $n; $i++) {
        $l = chr(65 + $i);
        $p = Poule::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'nom' => 'Poule '.$l]);
        foreach ([1, 2, 3, 4] as $r) {
            $e = new Equipe;
            $e->forceFill(['tournoi_id' => $t->id, 'poule_id' => $p->id, 'nom' => $r.'e '.$l, 'statut' => 'approuve'])->save();
            Classement::create(['tournoi_id' => $t->id, 'poule_id' => $p->id, 'equipe_id' => $e->id, 'rang' => $r, 'points' => 12 - 3 * $r + $i, 'joue' => 3,
                'gagne' => 0, 'nul' => 0, 'defaite' => 0, 'but_marque' => 5, 'but_encaisse' => 2, 'difference_but' => 3, 'carton_jaune' => 0, 'carton_rouge' => 0]);
            if ($r <= 2) {
                Qualification::create(['tournoi_id' => $t->id, 'equipe_id' => $e->id, 'poule_id' => $p->id, 'rang' => $r, 'type' => 'direct']);
            }
        }
    }

    return $t->fresh();
}

function affiches(array $paires): array
{
    return array_map(fn ($d) => $d[0].'-'.$d[1], $paires);
}

test('poule suivante, poules jumelées, poules en miroir : les affiches suivent la règle', function () {
    $s = app(SystemesCroisement::class);
    $p = places36(4, 2);
    expect(affiches($s->paires(SystemeCroisement::Rotation, $p)))->toBe(['1A-2B', '1B-2C', '1C-2D', '1D-2A'])
        // Jumelées : 1A-2B et 1B-2A dans deux moitiés différentes du tableau
        ->and(affiches($s->paires(SystemeCroisement::Jumelees, $p)))->toBe(['1A-2B', '1C-2D', '1B-2A', '1D-2C'])
        ->and(affiches($s->paires(SystemeCroisement::Miroir, $p)))->toBe(['1A-2D', '1B-2C', '1D-2A', '1C-2B']);
});

test('tableau protégé : les deux meilleurs ne peuvent se croiser qu’en finale', function () {
    expect(SystemesCroisement::ordreProtege(8))->toBe([1, 8, 4, 5, 2, 7, 3, 6]);
    $p = places36(4, 2);
    $p[0]['cle'] = [3, 5, 9];   // 1er A meilleur 1er
    $p[1]['cle'] = [2.5, 4, 8]; // 1er B deuxième
    $paires = app(SystemesCroisement::class)->paires(SystemeCroisement::Protege, $p);
    expect($paires[0][0])->toBe('1A')->and($paires[2][0])->toBe('1B');   // moitiés opposées
});

test('tous les systèmes automatiques : chaque qualifié une seule fois, jamais deux équipes de la même poule', function () {
    $s = app(SystemesCroisement::class);
    $formats = [[4, 2, 0], [3, 2, 2], [2, 2, 0], [8, 2, 0], [6, 2, 4], [5, 3, 1], [4, 1, 0], [3, 1, 1]];
    foreach (SystemeCroisement::cases() as $sys) {
        if (in_array($sys, [SystemeCroisement::Libre, SystemeCroisement::Personnalise], true)) {
            continue;
        }
        foreach ($formats as [$poules, $par, $rep]) {
            $places = places36($poules, $par, $rep);
            $paires = $s->paires($sys, $places, 7);
            $ids = array_merge(...$paires);
            expect($ids)->toHaveCount(count($places), "$sys->value {$poules}x{$par}+{$rep}")
                ->and(count(array_unique($ids)))->toBe(count($places));
            foreach ($paires as [$a, $b]) {
                $pa = substr($a, 1);
                $pb = substr($b, 1);
                expect($a[0] !== 'R' && $b[0] !== 'R' && $pa === $pb)->toBeFalse("$sys->value {$poules}x{$par}+{$rep} : $a contre $b");
            }
        }
    }
});

test('têtes de série : un 1er de poule n’affronte jamais un autre 1er', function () {
    foreach (range(1, 15) as $graine) {
        foreach (app(SystemesCroisement::class)->paires(SystemeCroisement::TetesDeSerie, places36(4, 2), $graine) as [$a, $b]) {
            expect($a[0])->toBe('1')->and($b[0])->toBe('2');
        }
    }
});

test('administration : croisements générés avec le système choisi, enregistré sur le tournoi', function () {
    $this->seed();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $t = tournoi36(4);
    Livewire::test(PhasesFinales::class)->set('tournoiId', $t->id)
        ->callAction('croisements', ['type' => 'jumelees'])->assertHasNoActionErrors();
    $duels = Croisement::where('tournoi_id', $t->id)->orderBy('position_croisement')->with(['equipe1', 'equipe2'])->get()
        ->map(fn ($c) => $c->equipe1->nom.' - '.$c->equipe2->nom)->all();
    expect($duels)->toBe(['1e A - 2e B', '1e C - 2e D', '1e B - 2e A', '1e D - 2e C'])
        ->and($t->fresh()->systeme_croisement)->toBe(SystemeCroisement::Jumelees)
        ->and(Fixture::where('tournoi_id', $t->id)->whereNotNull('phase_id')->whereHas('phase', fn ($q) => $q->where('type', 'quart_finale'))->count())->toBe(4);
});

test('tirs au but : obligatoires sur un nul du tableau final, ils désignent le vainqueur', function () {
    $this->seed();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $t = tournoi36(4);
    Livewire::test(PhasesFinales::class)->set('tournoiId', $t->id)->callAction('croisements', ['type' => 'rotation'])->callAction('publierTableau');
    $c = Croisement::where('tournoi_id', $t->id)->orderBy('position_croisement')->first();
    $f = $c->fixture;
    $f->update(['statut' => 'encours', 'score_domicile' => 1, 'score_exterieur' => 1]);
    expect($f->fresh()->exigeVainqueur())->toBeTrue();

    // Terminer sans tirs au but, ou avec des tirs au but à égalité : refusé
    Livewire::test(FeuilleMatch::class, ['record' => $f->id])->callAction('terminer', ['tab_domicile' => null, 'tab_exterieur' => null])
        ->assertHasActionErrors(['tab_domicile', 'tab_exterieur']);
    Livewire::test(FeuilleMatch::class, ['record' => $f->id])->callAction('terminer', ['tab_domicile' => 3, 'tab_exterieur' => 3])
        ->assertHasActionErrors(['tab_exterieur']);
    expect($f->fresh()->statut->value)->toBe('encours');

    Livewire::test(FeuilleMatch::class, ['record' => $f->id])->callAction('terminer', ['tab_domicile' => 3, 'tab_exterieur' => 4])->assertHasNoActionErrors();
    $f->refresh();
    expect($f->statut->value)->toBe('termine')->and($f->texteTirsAuBut())->toBe('Pen 3-4')->and($f->vainqueurId())->toBe((int) $f->equipe_exterieur_id);

    app(PhaseFinaleService::class)->determinerVainqueurs($c->phase);
    expect($c->fresh()->gagnant_id)->toBe((int) $f->equipe_exterieur_id);

    // Correction des tirs au but
    Livewire::test(FeuilleMatch::class, ['record' => $f->id])->callAction('tirsAuBut', ['tab_domicile' => 5, 'tab_exterieur' => 4])->assertHasNoActionErrors();
    expect($f->fresh()->vainqueurId())->toBe((int) $f->equipe_domicile_id);

    // Affiché sur le site
    $this->get(route('tournois.match', [$t, $f->id]))->assertOk()->assertSee('Fin du match · Pen 5-4');
});

test('match de poule nul : pas de tirs au but demandés', function () {
    $this->seed();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $t = tournoi36(2);
    $phase = Phase::where('tournoi_id', $t->id)->where('type', 'groupes')->first();
    $poule = Poule::where('tournoi_id', $t->id)->first();
    [$a, $b] = Equipe::where('poule_id', $poule->id)->take(2)->get()->all();
    $f = Fixture::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'poule_id' => $poule->id, 'equipe_domicile_id' => $a->id, 'equipe_exterieur_id' => $b->id,
        'statut' => 'encours', 'score_domicile' => 0, 'score_exterieur' => 0]);
    expect($f->fresh()->exigeVainqueur())->toBeFalse();
    Livewire::test(FeuilleMatch::class, ['record' => $f->id])->callAction('terminer')->assertHasNoActionErrors();
    expect($f->fresh()->statut->value)->toBe('termine')->and($f->fresh()->vainqueurId())->toBeNull();
});

test('schéma du tournoi : il montre le système d’affrontement et ses affiches', function () {
    $t = Tournoi::create(['nom' => 'Coupe miroir', 'description' => 'Test', 'date_debut' => now()->addDays(5), 'date_fin' => now()->addDays(9),
        'max_equipe' => 16, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'ouvert', 'systeme_croisement' => 'miroir']);
    $s = SchemaTournoi::pour($t);
    expect(array_map(fn ($m) => $m['a'].' - '.$m['b'], $s['tours'][0]['matchs']))->toBe(['1er A - 2e D', '1er B - 2e C', '1er D - 2e A', '1er C - 2e B']);
    $this->get(route('tournois.matchs', $t))->assertOk()->assertSee('Affrontements : poules en miroir')->assertSee('tirs au but');

    $t->update(['systeme_croisement' => 'tetes_serie']);
    $this->get(route('tournois.matchs', $t))->assertSee('Adversaire tiré au sort');
});

test('barrage : jamais la même poule, et un nul se règle aux tirs au but sans intervention', function () {
    $t = tournoi36(3);   // 6 qualifiés directs → 2 barrages : 3e C, 3e B, 3e A et 4e C
    $t->update(['choix_derniere_equipe' => 'barrage']);
    $s = app(QualificationService::class);
    expect($s->determinerQualifies($t->fresh())['action'])->toBe('barrage_cree');
    $m = $s->matchsBarrage($t);
    foreach ($m as $f) {
        expect($f->equipeDomicile->poule_id)->not->toBe($f->equipeExterieur->poule_id);
    }
    expect($m[0]->exigeVainqueur())->toBeTrue();
    $m[0]->update(['statut' => 'termine', 'score_domicile' => 2, 'score_exterieur' => 2, 'tab_domicile' => 5, 'tab_exterieur' => 3]);
    $m[1]->update(['statut' => 'termine', 'score_domicile' => 0, 'score_exterieur' => 1]);
    expect($s->determinerQualifies($t->fresh())['success'])->toBeTrue()
        ->and(Qualification::where('tournoi_id', $t->id)->pluck('equipe_id')->all())
        ->toContain($m[0]->equipe_domicile_id, $m[1]->equipe_exterieur_id)
        ->and(Qualification::where('tournoi_id', $t->id)->count())->toBe(8);
});
