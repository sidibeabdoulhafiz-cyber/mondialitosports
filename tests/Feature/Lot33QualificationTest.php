<?php

use App\Models\Classement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Qualification;
use App\Models\Tournoi;
use App\Services\QualificationService;
use App\Support\FormatTournoi;

/**
 * Tournoi de test : 3 poules de 4, 2 qualifiés par poule = 6 directs, tableau de 8, donc 2 places libres.
 * $troisiemes / $quatriemes : statistiques des 3es (et 4es) des poules A, B, C.
 */
function tournoiQualif(string $systeme, array $troisiemes, array $quatriemes = [], array $joues = [3, 3, 3]): Tournoi
{
    $t = Tournoi::create(['nom' => 'Coupe qualif '.$systeme, 'description' => 'Test', 'date_debut' => now(), 'date_fin' => now()->addDays(10),
        'max_equipe' => 12, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'choix_derniere_equipe' => $systeme, 'statut' => 'en_cours']);
    $phase = Phase::create(['tournoi_id' => $t->id, 'nom' => 'Phase de groupes', 'type' => 'groupes', 'ordre' => 1, 'type_croisement' => 'tirage', 'statut' => 'en_cours']);
    foreach (['A', 'B', 'C'] as $i => $lettre) {
        $p = Poule::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'nom' => 'Poule '.$lettre]);
        $lignes = [
            1 => ['points' => 9, 'but_marque' => 9, 'difference_but' => 6],
            2 => ['points' => 7, 'but_marque' => 7, 'difference_but' => 3],
            3 => $troisiemes[$i],
            4 => $quatriemes[$i] ?? ['points' => 0, 'but_marque' => 0, 'difference_but' => -8],
        ];
        foreach ($lignes as $rang => $stats) {
            $e = new Equipe;
            $e->forceFill(['tournoi_id' => $t->id, 'poule_id' => $p->id, 'nom' => $rang.'e '.$lettre, 'statut' => 'approuve'])->save();
            Classement::create(array_merge(['tournoi_id' => $t->id, 'poule_id' => $p->id, 'equipe_id' => $e->id, 'rang' => $rang, 'joue' => $joues[$i],
                'gagne' => 0, 'nul' => 0, 'defaite' => 0, 'but_encaisse' => 0, 'carton_jaune' => 0, 'carton_rouge' => 0], $stats));
        }
    }

    return $t->fresh();
}

function qualifiesNoms(Tournoi $t): array
{
    return Qualification::where('tournoi_id', $t->id)->with('equipe')->get()->pluck('equipe.nom')->sort()->values()->all();
}

function stats(int $pts, int $buts = 3, int $diff = 0, int $jaunes = 0, int $rouges = 0): array
{
    return ['points' => $pts, 'but_marque' => $buts, 'difference_but' => $diff, 'carton_jaune' => $jaunes, 'carton_rouge' => $rouges];
}

test('le tableau final est toujours complété à 2, 4, 8, 16 ou 32 places', function () {
    expect(FormatTournoi::placesPour(2))->toBe(2)->and(FormatTournoi::placesPour(3))->toBe(4)
        ->and(FormatTournoi::placesPour(6))->toBe(8)->and(FormatTournoi::placesPour(8))->toBe(8)
        ->and(FormatTournoi::placesPour(10))->toBe(16)->and(FormatTournoi::placesPour(20))->toBe(32);
});

test('meilleurs suivants : les 2 meilleurs 3es prennent les 2 places libres', function () {
    $t = tournoiQualif('best4e', [stats(6), stats(3), stats(4)]);
    $r = app(QualificationService::class)->determinerQualifies($t);
    expect($r['success'])->toBeTrue()->and(Qualification::where('tournoi_id', $t->id)->count())->toBe(8)
        ->and(qualifiesNoms($t))->toContain('3e A', '3e C')->not->toContain('3e B');
});

test('égalité parfaite à la limite : l’administration choisit, puis le calcul se termine', function () {
    $t = tournoiQualif('best4e', [stats(6), stats(4, 3, 1), stats(4, 3, 1)]);
    $s = app(QualificationService::class);
    $r = $s->determinerQualifies($t);
    expect($r['action'])->toBe('admin_choisis')->and($r['places'])->toBe(1)->and(count($r['candidats']))->toBe(2);
    expect(Qualification::where('tournoi_id', $t->id)->count())->toBe(0);

    $c = Equipe::where('tournoi_id', $t->id)->where('nom', '3e C')->value('id');
    expect($s->determinerQualifies($t, [$c])['success'])->toBeTrue();
    expect(qualifiesNoms($t))->toContain('3e A', '3e C')->not->toContain('3e B')
        ->and(Qualification::where('tournoi_id', $t->id)->where('type', 'admin_choix')->count())->toBe(1);
});

test('égalité sur plusieurs places : le nombre de places à choisir est indiqué', function () {
    $t = tournoiQualif('best4e', [stats(4, 3, 1), stats(4, 3, 1), stats(4, 3, 1)]);
    $r = app(QualificationService::class)->determinerQualifies($t);
    expect($r['places'])->toBe(2)->and(count($r['candidats']))->toBe(3);
});

test('meilleure attaque : le plus de buts marqués, même avec moins de points', function () {
    $t = tournoiQualif('attaque', [stats(6, 2), stats(3, 8), stats(4, 5)]);
    app(QualificationService::class)->determinerQualifies($t);
    expect(qualifiesNoms($t))->toContain('3e B', '3e C')->not->toContain('3e A');
});

test('fair-play : le moins de points de discipline (jaune 1, rouge 3)', function () {
    $t = tournoiQualif('fair_play', [stats(6, 3, 0, 1, 1), stats(3, 3, 0, 2, 0), stats(4, 3, 0, 0, 0)]);
    app(QualificationService::class)->determinerQualifies($t);
    // A : 1 + 3 = 4 points de discipline ; B : 2 ; C : 0
    expect(qualifiesNoms($t))->toContain('3e B', '3e C')->not->toContain('3e A');
});

test('tirage au sort : 2 des 3es, et le même résultat à chaque calcul', function () {
    $t = tournoiQualif('tirage', [stats(6), stats(3), stats(4)]);
    $s = app(QualificationService::class);
    $s->determinerQualifies($t);
    $premier = qualifiesNoms($t);
    $s->determinerQualifies($t);
    expect(qualifiesNoms($t))->toBe($premier)->and(count($premier))->toBe(8)
        ->and(count(array_filter($premier, fn ($n) => str_starts_with($n, '3e'))))->toBe(2);
});

test('moyenne par match quand les poules n’ont pas joué le même nombre de matchs', function () {
    // A : 6 points en 4 matchs (1,5) ; B : 5 points en 3 matchs (1,67) ; C : 2 points en 3 matchs
    $t = tournoiQualif('best4e', [stats(6), stats(5), stats(2)], [], [4, 3, 3]);
    app(QualificationService::class)->determinerQualifies($t);
    expect(qualifiesNoms($t))->toContain('3e A', '3e B');
    $c = app(QualificationService::class)->candidats($t, 2)->firstWhere('equipe_nom', '3e B');
    expect($c['moyenne'])->toBeTrue()->and($c['points'])->toBe(1.667);
});

test('barrage : matchs créés (meilleur contre moins bon), vainqueurs qualifiés, nul départagé par l’administration', function () {
    // Candidats : 3 troisièmes et le meilleur 4e (4 équipes pour 2 barrages)
    $t = tournoiQualif('barrage', [stats(6), stats(5), stats(4)], [stats(1), stats(3), stats(0)]);
    $s = app(QualificationService::class);

    $r = $s->determinerQualifies($t);
    expect($r['action'])->toBe('barrage_cree');
    $m = $s->matchsBarrage($t);
    expect($m)->toHaveCount(2)
        ->and([$m[0]->equipeDomicile->nom, $m[0]->equipeExterieur->nom])->toBe(['3e A', '4e B'])
        ->and([$m[1]->equipeDomicile->nom, $m[1]->equipeExterieur->nom])->toBe(['3e B', '3e C'])
        ->and($m[0]->libellesPhase()[0])->toBe('Barrage 1')->and($m[1]->libellesPhase()[0])->toBe('Barrage 2');

    // Pas encore joués
    expect($s->determinerQualifies($t)['success'])->toBeFalse();

    $m[0]->update(['statut' => 'termine', 'score_domicile' => 0, 'score_exterieur' => 2]);
    $m[1]->update(['statut' => 'termine', 'score_domicile' => 1, 'score_exterieur' => 1]);
    $r = $s->determinerQualifies($t);
    expect($r['action'])->toBe('admin_choisis')->and($r['places'])->toBe(1);

    $c = Equipe::where('tournoi_id', $t->id)->where('nom', '3e C')->value('id');
    expect($s->determinerQualifies($t, [$c])['success'])->toBeTrue();
    expect(Qualification::where('tournoi_id', $t->id)->count())->toBe(8)
        ->and(qualifiesNoms($t))->toContain('4e B', '3e C')->not->toContain('3e A', '3e B');
    expect(Fixture::where('tournoi_id', $t->id)->where('est_barrage', true)->count())->toBe(2);
});

test('un qualifié par poule : 3 directs, tableau de 4, la place libre va à un 2e', function () {
    $t = tournoiQualif('best4e', [stats(6), stats(3), stats(4)]);
    $t->update(['nbr_equipe_qualifie_poule' => 1]);
    $r = app(QualificationService::class)->determinerQualifies($t->fresh());
    // Les trois 2es ont les mêmes résultats : égalité parfaite, l'administration choisit 1 équipe parmi 3
    expect($r['action'])->toBe('admin_choisis')->and($r['places'])->toBe(1)->and(count($r['candidats']))->toBe(3);
});

test('pas assez d’équipes classées pour les barrages : message clair', function () {
    $t = tournoiQualif('barrage', [stats(6), stats(3), stats(4)]);
    $t->update(['nbr_equipe_qualifie_poule' => 4]);   // 3 poules × 4 = 12 directs → tableau de 16 : 4 libres, pas assez d'équipes
    $r = app(QualificationService::class)->determinerQualifies($t->fresh());
    expect($r['success'])->toBeFalse()->and($r['message'])->toContain('Pas assez');
});

test('administration : égalité départagée depuis la page Phases finales, barrages affichés', function () {
    $this->seed();
    $this->actingAs(\App\Models\User::where('role', 'admin')->firstOrFail());
    $t = tournoiQualif('best4e', [stats(6), stats(4, 3, 1), stats(4, 3, 1)]);
    $c = Equipe::where('tournoi_id', $t->id)->where('nom', '3e C')->value('id');

    \Livewire\Livewire::test(\App\Filament\Pages\PhasesFinales::class)->set('tournoiId', $t->id)
        ->callAction('qualifies')
        ->assertSet('placesADepartager', 1)
        ->callAction('choisir4e', ['equipes' => $c])
        ->assertHasNoActionErrors();
    expect(qualifiesNoms($t))->toContain('3e A', '3e C')->and(Qualification::where('tournoi_id', $t->id)->count())->toBe(8);

    $b = tournoiQualif('barrage', [stats(6), stats(5), stats(4)], [stats(1), stats(3), stats(0)]);
    \Livewire\Livewire::test(\App\Filament\Pages\PhasesFinales::class)->set('tournoiId', $b->id)
        ->callAction('qualifies')->assertSee('Matchs de barrage')->assertSee('3e A');
});

test('meilleure défense : le moins de buts encaissés, sans match supplémentaire', function () {
    $t = tournoiQualif('defense', [stats(6) + ['but_encaisse' => 9], stats(3) + ['but_encaisse' => 2], stats(4) + ['but_encaisse' => 4]]);
    app(QualificationService::class)->determinerQualifies($t);
    expect(qualifiesNoms($t))->toContain('3e B', '3e C')->not->toContain('3e A')
        ->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(0);
});

test('le plus de victoires : départage par le nombre de matchs gagnés', function () {
    $t = tournoiQualif('victoires', [stats(4) + ['gagne' => 1], stats(3) + ['gagne' => 2], stats(4, 3, 2) + ['gagne' => 1]]);
    app(QualificationService::class)->determinerQualifies($t);
    // B a 2 victoires ; A et C 1 victoire chacun, C passe grâce à sa différence de buts
    expect(qualifiesNoms($t))->toContain('3e B', '3e C')->not->toContain('3e A');
});

test('les 7 systèmes sont proposés avec leur explication', function () {
    expect(\App\Enums\ChoixDerniereEquipe::cases())->toHaveCount(7);
    foreach (\App\Enums\ChoixDerniereEquipe::cases() as $c) {
        expect($c->explication())->not->toBeEmpty()->and($c->label())->not->toBeEmpty();
    }
});
