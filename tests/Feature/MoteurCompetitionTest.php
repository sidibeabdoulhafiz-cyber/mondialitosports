<?php

use App\Filament\Pages\PhasesFinales;
use App\Mail\ProgrammeEquipe;
use App\Models\Carton;
use App\Models\Classement;
use App\Models\DecisionQualification;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\JournalCompetition;
use App\Models\Phase;
use App\Models\Tirage;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\ClassementService;
use App\Services\Competition\Departage;
use App\Services\Competition\Moteur;
use App\Services\Competition\Regles;
use App\Services\Competition\Statistiques;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->moteur = app(Moteur::class);
});

function tournoiTpt(int $n, array $reglages = []): Tournoi
{
    $t = Tournoi::create(['nom' => 'Coupe TPT '.$n.' '.uniqid(), 'description' => 'x', 'date_debut' => now()->addDays(3), 'date_fin' => now()->addDays(30),
        'max_equipe' => $n, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'en_cours',
        'format_competition' => 'elimination', 'mode_elimination' => 'tour_par_tour'] + $reglages);
    for ($i = 1; $i <= $n; $i++) {
        $p = User::factory()->create(['role' => 'president']);
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $t->id, 'nom' => sprintf('Équipe %02d', $i), 'statut' => 'approuve', 'president_id' => $p->id])->save();
    }

    return $t->fresh();
}

/** Joue le tour publié : le « domicile » gagne ; buts = son numéro d'équipe modulo 4 + 1 (attaques différentes). */
function jouerTour(Phase $phase, ?callable $score = null): void
{
    foreach (Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('phase_id', $phase->id)->get() as $f) {
        [$d, $e] = $score ? $score($f) : [((int) substr($f->equipeDomicile->nom, -2)) % 4 + 1, 0];
        $f->update(['score_domicile' => $d, 'score_exterieur' => $e, 'statut' => 'termine']);
    }
}

/** Déroule tout le tournoi ; retourne les tours [n équipes => n matchs]. */
function derouler(Tournoi $t, User $admin, Moteur $moteur): array
{
    $tours = [];
    for ($k = 0; $k < 12; $k++) {
        try {
            $tirage = $moteur->preparer($t, $admin);
        } catch (ValidationException $e) {
            break;   // finale jouée
        }
        $phase = $moteur->publier($tirage, $admin);
        $tours[] = [$phase->nom, $tirage->resultat['equipes'], Fixture::where('phase_id', $phase->id)->count(), count($tirage->resultat['exemptes']), count($tirage->resultat['repeches'])];
        jouerTour($phase);
    }

    return $tours;
}

test('scénario de référence, 24 équipes : 12 matchs, 12 qualifiées, 6, puis 3 → exemption tirée au sort + barrage + finale', function () {
    $t = tournoiTpt(24);
    $tirage = $this->moteur->preparer($t, $this->admin);
    expect($tirage->statut)->toBe('brouillon')->and(count($tirage->resultat['duels']))->toBe(12)->and($tirage->resultat['exemptes'])->toBe([]);
    expect(Phase::where('tournoi_id', $t->id)->count())->toBe(0);   // brouillon : rien de créé
    $ids = collect($tirage->resultat['duels'])->flatMap(fn ($d) => [$d['a'], $d['b']]);
    expect($ids->unique()->count())->toBe(24);   // chaque équipe a exactement un adversaire

    $phase = $this->moteur->publier($tirage, $this->admin);
    expect(Fixture::where('phase_id', $phase->id)->count())->toBe(12)->and($phase->nom)->toBe('Tour 1 (24 équipes)');
    Mail::assertSent(ProgrammeEquipe::class, 24);   // chaque président reçoit sa rencontre
    jouerTour($phase);

    $t2 = $this->moteur->preparer($t, $this->admin);   // clôture le tour 1
    expect(DecisionQualification::where('phase_id', $phase->id)->where('decision', 'qualifiee')->count())->toBe(12)
        ->and(DecisionQualification::where('phase_id', $phase->id)->where('decision', 'eliminee')->count())->toBe(12)
        ->and(DecisionQualification::where('phase_id', $phase->id)->first()->explication)->toMatch('/^(Vainqueur|Battue) \d+-\d+/');
    expect(count($t2->resultat['duels']))->toBe(6);
    $p2 = $this->moteur->publier($t2, $this->admin);
    jouerTour($p2);

    $t3 = $this->moteur->preparer($t, $this->admin);
    expect($t3->resultat['equipes'])->toBe(6)->and(count($t3->resultat['duels']))->toBe(3);
    $p3 = $this->moteur->publier($t3, $this->admin);
    jouerTour($p3);

    // 3 équipes : une exemption tirée au sort, un barrage, puis la finale contre l'exemptée
    $t4 = $this->moteur->preparer($t, $this->admin);
    expect($t4->resultat['equipes'])->toBe(3)->and(count($t4->resultat['duels']))->toBe(1)->and(count($t4->resultat['exemptes']))->toBe(1)
        ->and($t4->resultat['exemptes'][0]['raison'])->toContain('tirée au sort');
    $p4 = $this->moteur->publier($t4, $this->admin);
    expect($p4->nom)->toBe('Barrage pour la finale')->and(Fixture::where('phase_id', $p4->id)->count())->toBe(1)
        ->and(DecisionQualification::where('phase_id', $p4->id)->where('decision', 'exemptee')->count())->toBe(1);
    $exempte = $t4->resultat['exemptes'][0]['id'];
    jouerTour($p4);

    $t5 = $this->moteur->preparer($t, $this->admin);
    $finaleIds = [$t5->resultat['duels'][0]['a'], $t5->resultat['duels'][0]['b']];
    expect($finaleIds)->toContain($exempte);
    $p5 = $this->moteur->publier($t5, $this->admin);
    expect($p5->nom)->toBe('Finale');
    jouerTour($p5);
    $champion = $this->moteur->terminer($t, $this->admin);
    expect($champion)->not->toBeNull()->and($t->fresh()->champion_id)->toBe($champion->id);
    expect(fn () => $this->moteur->preparer($t, $this->admin))->toThrow(ValidationException::class);

    // 23 matchs pour 24 équipes ; classement final complet ; journal d'audit
    expect(Fixture::where('tournoi_id', $t->id)->count())->toBe(23);
    $final = $this->moteur->classementFinal($t);
    expect($final)->toHaveCount(24)->and($final->first()['equipe']->id)->toBe($champion->id)->and($final->get(1)['statut'])->toBe('Éliminée : Finale');
    expect(JournalCompetition::where('tournoi_id', $t->id)->where('action', 'tirage_publie')->count())->toBe(5);
});

test('autres tailles : 8, 12, 16, 32, 48 équipes jusqu’au champion, n − 1 matchs, jamais de match impossible', function (int $n) {
    $t = tournoiTpt($n);
    $tours = derouler($t, $this->admin, $this->moteur);
    expect($t->fresh()->champion_id)->not->toBeNull()
        ->and(Fixture::where('tournoi_id', $t->id)->count())->toBe($n - 1)
        ->and(Fixture::where('tournoi_id', $t->id)->where(fn ($q) => $q->whereNull('equipe_domicile_id')->orWhereNull('equipe_exterieur_id'))->count())->toBe(0);
    // Chaque équipe n'est qualifiée qu'une fois par tour
    expect(DecisionQualification::where('tournoi_id', $t->id)->selectRaw('phase_id, equipe_id, count(*) c')->groupBy('phase_id', 'equipe_id')->having('c', '>', 1)->count())->toBe(0);
})->with([8, 12, 16, 32, 48]);

test('nombre impair : exemption de la mieux classée selon les critères, ou repêchage du meilleur perdant', function () {
    // 6 → 3 avec « exemption_criteres » et la meilleure attaque comme critère
    $t = tournoiTpt(12, ['regle_impair' => 'exemption_criteres', 'criteres' => ['buts_marques', 'tirage_au_sort']]);
    foreach ([1, 2] as $k) {
        $p = $this->moteur->publier($this->moteur->preparer($t, $this->admin), $this->admin);
        jouerTour($p);
    }
    $tirage = $this->moteur->preparer($t, $this->admin);   // 3 équipes
    $ex = $tirage->resultat['exemptes'][0];
    expect($ex['raison'])->toContain('mieux classée')->toContain('Meilleure attaque');
    $enLice = collect($tirage->resultat['duels'])->flatMap(fn ($d) => [$d['a'], $d['b']])->push($ex['id']);
    $buts = fn ($id) => (int) Fixture::where('tournoi_id', $t->id)->where('statut', 'termine')->get()
        ->sum(fn ($f) => (int) $f->equipe_domicile_id === $id ? $f->score_domicile : ((int) $f->equipe_exterieur_id === $id ? $f->score_exterieur : 0));
    expect($buts($ex['id']))->toBe($enLice->map($buts)->max());

    // 6 → 3 avec repêchage : 4 équipes, pas d'exemption
    $t2 = tournoiTpt(12, ['regle_impair' => 'repechage', 'criteres' => ['buts_encaisses', 'tirage_au_sort']]);
    foreach ([1, 2] as $k) {
        jouerTour($this->moteur->publier($this->moteur->preparer($t2, $this->admin), $this->admin));
    }
    $tir = $this->moteur->preparer($t2, $this->admin);
    expect($tir->resultat['equipes'])->toBe(4)->and($tir->resultat['exemptes'])->toBe([])->and($tir->resultat['repeches'])->toHaveCount(1)
        ->and($tir->resultat['repeches'][0]['raison'])->toContain('Meilleur perdant');
    $p = $this->moteur->publier($tir, $this->admin);
    expect($p->nom)->toBe('Demi-finales')
        ->and(DecisionQualification::where('equipe_id', $tir->resultat['repeches'][0]['id'])->where('decision', 'repechee')->exists())->toBeTrue();
});

test('match nul : tirs au but obligatoires, les critères ne tranchent que si le règlement le prévoit', function () {
    $t = tournoiTpt(4);
    $p = $this->moteur->publier($this->moteur->preparer($t, $this->admin), $this->admin);
    jouerTour($p, fn () => [1, 1]);
    expect(fn () => $this->moteur->preparer($t, $this->admin))->toThrow(ValidationException::class, 'tirs au but');
    Fixture::where('phase_id', $p->id)->update(['tab_domicile' => 5, 'tab_exterieur' => 4]);
    $tir = $this->moteur->preparer($t, $this->admin);
    expect(DecisionQualification::where('phase_id', $p->id)->where('decision', 'qualifiee')->first()->explication)->toContain('tirs au but');

    $t2 = tournoiTpt(4, ['regle_nul' => 'criteres', 'criteres' => ['fair_play', 'tirage_au_sort'], 'bareme_fair_play' => ['jaune' => 2, 'rouge' => 5, 'jaune_rouge' => 4]]);
    $p2 = $this->moteur->publier($this->moteur->preparer($t2, $this->admin), $this->admin);
    $f = Fixture::where('phase_id', $p2->id)->first();
    Carton::create(['fixture_id' => $f->id, 'equipe_id' => $f->equipe_domicile_id, 'joueur_id' => Joueur::create(['equipe_id' => $f->equipe_domicile_id, 'nom' => 'X', 'prenom' => 'Y'])->id, 'type' => 'jaune']);
    jouerTour($p2, fn () => [0, 0]);
    expect($f->fresh()->exigeVainqueur())->toBeFalse();
    $this->moteur->preparer($t2, $this->admin);
    $d = DecisionQualification::where('phase_id', $p2->id)->where('equipe_id', $f->equipe_exterieur_id)->first();
    expect($d->decision)->toBe('qualifiee')->and($d->explication)->toContain('meilleur fair-play (0 point de pénalité contre 2)');
});

test('tirage publié : pas de modification discrète ; refaire = motif obligatoire, avant le premier match, tracé', function () {
    $t = tournoiTpt(8);
    $tirage = $this->moteur->preparer($t, $this->admin);
    $p = $this->moteur->publier($tirage, $this->admin);
    expect(fn () => $this->moteur->publier($tirage->fresh(), $this->admin))->toThrow(ValidationException::class);
    expect(fn () => $this->moteur->refaire($tirage->fresh(), $this->admin, ''))->toThrow(ValidationException::class);
    $nouveau = $this->moteur->refaire($tirage->fresh(), $this->admin, 'Équipe 03 forfait avant le tournoi');
    expect($tirage->fresh()->statut)->toBe('remplace')->and($tirage->fresh()->motif)->toContain('forfait')
        ->and($nouveau->remplace_id)->toBe($tirage->id)->and(Phase::find($p->id))->toBeNull()
        ->and(JournalCompetition::where('action', 'tirage_refait')->first()->details)->toContain('forfait');
    $p2 = $this->moteur->publier($nouveau, $this->admin);
    Fixture::where('phase_id', $p2->id)->first()->update(['statut' => 'encours']);
    expect(fn () => $this->moteur->refaire($nouveau->fresh(), $this->admin, 'Encore un changement'))->toThrow(ValidationException::class, 'commencé');
    expect(fn () => $this->moteur->preparer($t, User::factory()->create(['role' => 'gestionnaire'])))->toThrow(HttpException::class);
});

test('départage : critères successifs, expliqués ; tirage au sort conservé ; confrontation directe', function () {
    $t = tournoiTpt(3, ['criteres' => ['difference_buts', 'buts_marques', 'buts_encaisses', 'tirage_au_sort']]);
    [$a, $b, $c] = Equipe::where('tournoi_id', $t->id)->orderBy('id')->pluck('id')->all();
    $ph = Phase::create(['tournoi_id' => $t->id, 'nom' => 'G', 'type' => 'groupes', 'ordre' => 1]);
    $m = fn ($d, $e, $sd, $se) => Fixture::create(['tournoi_id' => $t->id, 'phase_id' => $ph->id, 'equipe_domicile_id' => $d, 'equipe_exterieur_id' => $e, 'score_domicile' => $sd, 'score_exterieur' => $se, 'statut' => 'termine']);
    $m($a, $b, 3, 1);
    $m($b, $c, 3, 1);
    $m($c, $a, 3, 1);   // 3 points chacun, différence 0 partout, 4 buts marqués chacun
    $stats = new Statistiques(Fixture::where('phase_id', $ph->id)->get(), [$a, $b, $c], ['jaune' => 1]);
    $r = (new Departage($t, $stats))->classer([$a, $b, $c], ['difference_buts', 'buts_marques', 'buts_encaisses', 'tirage_au_sort'], parPoints: true);
    expect($r['ordre'])->toHaveCount(3)->and(collect($r['raisons'])->every(fn ($x) => str_contains($x, 'tirage au sort')))->toBeTrue();
    $premier = $r['ordre'];
    expect((new Departage($t, $stats))->classer([$a, $b, $c], ['tirage_au_sort'])['ordre'])->toBe($premier);   // ordre conservé

    $r2 = (new Departage($t, $stats))->classer([$a, $b], ['confrontation_directe']);
    expect($r2['ordre'])->toBe([$a, $b])->and($r2['raisons'][$a.'-'.$b])->toBe('confrontation directe');
});

test('règles par phase : héritées, propres ou combinées', function () {
    $t = tournoiTpt(2, ['criteres' => ['difference_buts', 'tirage_au_sort'], 'regles_phases' => [
        ['phase' => 'tour_1', 'mode' => 'propres', 'criteres' => ['buts_marques']],
        ['phase' => 'tour_2', 'mode' => 'combinees', 'criteres' => ['fair_play']],
        ['phase' => 'finale', 'mode' => 'herite', 'criteres' => ['victoires']],
    ]]);
    $R = Regles::class;
    expect($R::pour($t, ['tour_1'])['criteres'])->toBe(['buts_marques'])
        ->and($R::pour($t, ['tour_2'])['criteres'])->toBe(['fair_play', 'difference_buts', 'tirage_au_sort'])
        ->and($R::pour($t, ['finale', 'tour_3'])['criteres'])->toBe(['difference_buts', 'tirage_au_sort'])
        ->and($R::pour($t, ['tour_9'])['source'])->toBe('Règles générales du tournoi');
});

test('administration : préparer, voir l’aperçu, publier, programmer en masse et prévenir les présidents', function () {
    $t = tournoiTpt(6, ['criteres' => ['buts_marques', 'tirage_au_sort']]);
    $this->actingAs($this->admin);
    $page = Livewire\Livewire::test(PhasesFinales::class)->set('tournoiId', $t->id)
        ->assertSee('Élimination tour par tour')->assertActionHidden('tirerTableau')
        ->callAction('preparerTour')->assertNotified()->assertSee('Brouillon du tirage');
    expect(Phase::where('tournoi_id', $t->id)->count())->toBe(0);
    $page->callAction('publierTirage')->assertNotified();
    $phase = Phase::where('tournoi_id', $t->id)->firstOrFail();
    Mail::assertSent(ProgrammeEquipe::class, 6);

    $page->callAction('programmer', ['date' => now()->addDays(2)->toDateString(), 'heure' => '15:00', 'intervalle' => 90, 'terrains' => ['Terrain A', 'Terrain B'], 'fin' => '21:00', 'prevenir' => true], ['phase' => $phase->id])->assertHasNoActionErrors();
    $f = Fixture::where('phase_id', $phase->id)->orderBy('date_planifie')->orderBy('terrain')->get();
    expect($f->pluck('terrain')->all())->toBe(['Terrain A', 'Terrain B', 'Terrain A'])
        ->and($f->first()->date_planifie->format('H:i'))->toBe('15:00')->and($f->last()->date_planifie->format('H:i'))->toBe('16:30');
    Mail::assertSent(ProgrammeEquipe::class, 12);   // + le programme de chaque équipe
    expect(JournalCompetition::where('tournoi_id', $t->id)->where('action', 'programmation')->exists())->toBeTrue();

    // Public : schéma et règles, avant et pendant la compétition
    $this->get(route('tournois.schema', $t))->assertOk()->assertSee('Comment se joue le tournoi')->assertSee('Meilleure attaque')->assertSee('Barrage pour la finale');
});

test('tournoi à poules : schéma toujours affiché, poules classées avec les critères configurés et leur explication', function () {
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->get(route('tournois.schema', $t))->assertOk()->assertSee('Comment se joue');
    $c = Classement::where('tournoi_id', $t->id)->orderBy('poule_id')->orderBy('rang')->first();
    app(ClassementService::class)->recalculer($c->poule);
    expect(Classement::where('poule_id', $c->poule_id)->where('rang', 1)->value('explication'))->not->toBeNull();
});

test('brouillon du tirage : « Supprimer le brouillon » l’abandonne vraiment, depuis la boîte du brouillon', function () {
    $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);
    $t = tournoiTpt(8);
    $page = Livewire\Livewire::test(PhasesFinales::class)->set('tournoiId', $t->id)->callAction('preparerTour');
    expect(app(Moteur::class)->brouillon($t))->not->toBeNull();
    $page->assertSee('Brouillon du tirage')->callAction('supprimerBrouillonTirage');
    expect(app(Moteur::class)->brouillon($t))->toBeNull()
        ->and(Tirage::where('tournoi_id', $t->id)->value('statut'))->toBe('abandonne')
        ->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(0);
});
