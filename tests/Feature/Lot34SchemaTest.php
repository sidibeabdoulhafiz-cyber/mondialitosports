<?php

use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Models\User;
use App\Support\SchemaTournoi;

function tournoiVide(array $reglages = []): Tournoi
{
    return Tournoi::create(array_merge([
        'nom' => 'Coupe des quartiers', 'description' => 'Test', 'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(20),
        'max_equipe' => 12, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'choix_derniere_equipe' => 'barrage', 'statut' => 'ouvert',
    ], $reglages));
}

test('schéma : 3 poules de 4, 2 qualifiés : tableau de 8 avec 2 repêchés, 7 matchs, 3 tours', function () {
    $s = SchemaTournoi::pour(tournoiVide());
    expect(count($s['poules']))->toBe(3)->and($s['directs'])->toBe(6)->and($s['places'])->toBe(8)->and($s['libres'])->toBe(2)
        ->and($s['nbMatchsFinale'])->toBe(7)->and(array_column($s['tours'], 'nom'))->toBe(['Quarts de finale', 'Demi-finales', 'Finale']);

    $premier = $s['tours'][0]['matchs'];
    expect($premier)->toHaveCount(4)->and($s['tours'][1]['matchs'][0]['a'])->toBe('Vainqueur 1er quart')
        ->and($s['tours'][2]['matchs'][0]['numero'])->toBe(7);
    $labels = collect($premier)->flatMap(fn ($m) => [$m['a'], $m['b']]);
    expect($labels->sort()->values()->all())->toBe(['1er A', '1er B', '1er C', '2e A', '2e B', '2e C', 'Repêché 1', 'Repêché 2']);
});

test('schéma : jamais deux équipes de la même poule au premier tour', function () {
    foreach ([[8, 4, 2], [16, 4, 2], [12, 4, 2], [24, 4, 2], [16, 4, 1], [20, 5, 2]] as [$max, $parPoule, $q]) {
        $s = SchemaTournoi::pour(tournoiVide(['max_equipe' => $max, 'max_equipe_poule' => $parPoule, 'nbr_equipe_qualifie_poule' => $q]));
        foreach ($s['tours'][0]['matchs'] as $m) {
            $pa = preg_match('/ (\S+)$/', $m['a'], $x) && ! str_starts_with($m['a'], 'Repêché') ? $x[1] : null;
            $pb = preg_match('/ (\S+)$/', $m['b'], $y) && ! str_starts_with($m['b'], 'Repêché') ? $y[1] : null;
            expect($pa === null || $pa !== $pb)->toBeTrue("$max équipes : {$m['a']} contre {$m['b']}");
        }
    }
});

test('page Matchs sans match : schéma complet avec les explications', function () {
    $t = tournoiVide();
    $this->get(route('tournois.matchs', $t))->assertOk()
        ->assertSee('Le calendrier n’est pas encore publié.')->assertSee('Le parcours')->assertSee('Les poules')
        ->assertSee('Le tableau final')->assertSee('Questions fréquentes')->assertSee('Repêché 1')->assertSee('Vainqueur de la finale')->assertSee('1er quart de finale')->assertSee('2e demi-finale')
        ->assertSee('Qui peut être repêché ?')->assertSee('match de barrage');
});

test('page Matchs avec des matchs : « Comment se joue le tournoi » repliable ; phase finale sans tableau : tableau vide prêt', function () {
    $this->seed();
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    expect(Fixture::where('tournoi_id', $t->id)->exists())->toBeTrue();
    $this->get(route('tournois.matchs', $t))->assertOk()->assertSee('Comment se joue le tournoi')->assertDontSee('Le calendrier n’est pas encore publié.');

    $vide = tournoiVide();
    $this->get(route('tournois.phase-finale', $vide))->assertOk()
        ->assertSee('Le tableau est prêt : il attend ses équipes.')->assertSee('1er quart de finale')->assertSee('Vainqueur de la finale')->assertDontSee('Questions fréquentes');
});

test('espace président : l’essentiel du règlement du tournoi en cours, pas pour un spectateur', function () {
    $t = tournoiVide(['licences_gratuites' => 12, 'prix_licence' => 1500, 'licences_supplementaires_max' => 5, 'max_joueurs_equipe' => 18]);
    $p = User::factory()->create(['role' => 'president']);
    $e = new Equipe;
    $e->forceFill(['tournoi_id' => $t->id, 'president_id' => $p->id, 'nom' => 'Lions', 'statut' => 'approuve'])->save();

    $this->actingAs($p)->get(route('compte'))->assertOk()
        ->assertSee('l’essentiel du règlement')->assertSee('Coupe des quartiers')->assertSee('tableau final de 8 équipes')
        ->assertSee('2 places de repêchage, attribuées par barrage')->assertSee('12 licences offertes, puis 1 500 F CFA la licence (5 au plus) ; 18 joueurs au plus par équipe.');
    $this->actingAs(User::factory()->create())->get(route('compte'))->assertDontSee('l’essentiel du règlement');
});
