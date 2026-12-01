<?php

use App\Models\Croisement;
use App\Models\DecisionQualification;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\JournalCompetition;
use App\Models\Phase;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\Competition\Etapes;
use App\Services\Competition\Moteur;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->moteur = app(Moteur::class);
});

function tournoiChallenge(int $n = 24, array $reglages = []): Tournoi
{
    $t = Tournoi::create(array_merge(['nom' => 'Challenge '.$n.' '.uniqid(), 'description' => 'x', 'date_debut' => now()->addDays(3), 'date_fin' => now()->addDays(30),
        'max_equipe' => $n, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'en_cours',
        'format_competition' => 'elimination', 'mode_elimination' => 'challenge', 'etapes' => Etapes::challenge24()], $reglages));
    for ($i = 1; $i <= $n; $i++) {
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $t->id, 'nom' => sprintf('Club %02d', $i), 'statut' => 'approuve', 'president_id' => User::factory()->create(['role' => 'president'])->id])->save();
    }

    return $t->fresh();
}

/** Score : le « domicile » gagne ; ses buts = $buts($f). */
function jouer(Phase $p, ?callable $buts = null): void
{
    foreach (Fixture::where('phase_id', $p->id)->get() as $f) {
        $f->update(['score_domicile' => $buts ? $buts($f) : 1, 'score_exterieur' => 0, 'statut' => 'termine']);
    }
}

test('Challenge 24 équipes de bout en bout : 12 matchs, 4 protégées, barrages, quarts protégés, demi-finales 1-4 et 2-3, finale, champion', function () {
    $t = tournoiChallenge(24, ['petite_finale' => true]);
    // Premier tour : 12 matchs
    $tir1 = $this->moteur->preparer($t, $this->admin);
    expect(count($tir1->resultat['duels']))->toBe(12);
    $p1 = $this->moteur->publier($tir1, $this->admin);
    expect($p1->nom)->toBe('Premier tour')->and(Fixture::where('phase_id', $p1->id)->count())->toBe(12);
    // Les vainqueurs marquent 1 à 12 buts selon leur match : les 4 meilleures attaques sont connues d'avance
    $rang = 0;
    $butsPar = [];
    foreach (Fixture::where('phase_id', $p1->id)->orderBy('id')->get() as $f) {
        $b = ++$rang;
        $butsPar[$f->equipe_domicile_id] = $b;
        $f->update(['score_domicile' => $b, 'score_exterieur' => 0, 'statut' => 'termine']);
    }
    arsort($butsPar);
    $attendues = array_slice(array_keys($butsPar), 0, 4);

    // Barrages : la clôture du 1er tour qualifie directement les 4 meilleures
    $tir2 = $this->moteur->preparer($t, $this->admin);
    $protegees = DecisionQualification::where('phase_id', $p1->id)->where('decision', 'protegee')->pluck('equipe_id')->map(fn ($i) => (int) $i)->sort()->values()->all();
    expect($protegees)->toBe(collect($attendues)->map(fn ($i) => (int) $i)->sort()->values()->all())
        ->and(DecisionQualification::where('phase_id', $p1->id)->where('decision', 'qualifiee')->count())->toBe(8)
        ->and(DecisionQualification::where('phase_id', $p1->id)->where('decision', 'eliminee')->count())->toBe(12)
        ->and(DecisionQualification::where('phase_id', $p1->id)->where('decision', 'protegee')->first()->explication)->toContain('Qualifiée directement')->toContain('but(s) marqué(s)')
        ->and($p1->fresh()->regles['selection']['classement'])->toHaveCount(12);
    expect(count($tir2->resultat['duels']))->toBe(4);
    $barragistes = collect($tir2->resultat['duels'])->flatMap(fn ($d) => [$d['a'], $d['b']]);
    expect($barragistes->intersect($protegees))->toBeEmpty();
    $p2 = $this->moteur->publier($tir2, $this->admin);
    expect($p2->nom)->toBe('Barrages')->and(Fixture::where('phase_id', $p2->id)->count())->toBe(4);
    jouer($p2);

    // Quarts : 4 protégées + 4 vainqueurs des barrages, jamais deux protégées ensemble
    $tir3 = $this->moteur->preparer($t, $this->admin);
    expect(count($tir3->resultat['duels']))->toBe(4)->and($tir3->resultat['methode'])->toContain('protection');
    foreach ($tir3->resultat['duels'] as $d) {
        expect((int) in_array($d['a'], $protegees, true) + (int) in_array($d['b'], $protegees, true))->toBe(1);
    }
    $p3 = $this->moteur->publier($tir3, $this->admin);
    jouer($p3);
    $vq = Croisement::where('phase_id', $p3->id)->orderBy('position_croisement')->get()->map(fn ($c) => (int) $c->fresh()->fixture->vainqueurId())->values();

    // Demi-finales : VQ1 – VQ4 et VQ2 – VQ3, sans nouveau tirage
    $tir4 = $this->moteur->preparer($t, $this->admin);
    expect($tir4->resultat['duels'][0])->toMatchArray(['a' => $vq[0], 'b' => $vq[3]])
        ->and($tir4->resultat['duels'][1])->toMatchArray(['a' => $vq[1], 'b' => $vq[2]])
        ->and($tir4->resultat['methode'])->toContain('Tableau fixe');
    $p4 = $this->moteur->publier($tir4, $this->admin);
    jouer($p4);

    // Finale + match pour la 3e place
    $tir5 = $this->moteur->preparer($t, $this->admin);
    $p5 = $this->moteur->publier($tir5, $this->admin);
    expect($p5->nom)->toBe('Finale');
    $petite = Phase::where('tournoi_id', $t->id)->where('type', 'troisieme_place')->firstOrFail();
    expect(Fixture::where('phase_id', $petite->id)->count())->toBe(1);
    jouer($p5);
    jouer($petite);
    $champion = $this->moteur->terminer($t, $this->admin);
    expect($champion)->not->toBeNull()->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(12 + 4 + 4 + 2 + 1 + 1);
    $final = $this->moteur->classementFinal($t);
    expect($final->pluck('statut')->take(4)->all())->toBe(['Championne', 'Éliminée : Finale', '3e place', '4e place'])->and($final)->toHaveCount(24);
    // Aucune rencontre en double
    expect(Fixture::where('tournoi_id', $t->id)->selectRaw('phase_id, equipe_domicile_id, equipe_exterieur_id, count(*) c')->groupBy('phase_id', 'equipe_domicile_id', 'equipe_exterieur_id')->having('c', '>', 1)->count())->toBe(0);
});

test('égalités pour la sélection des 4 meilleures : critères successifs, puis tirage au sort de dernier recours', function () {
    $etapes = Etapes::challenge24();
    $etapes[0]['criteres_directes'] = ['buts_marques', 'buts_encaisses'];
    $t = tournoiChallenge(24, ['etapes' => $etapes]);
    $p1 = $this->moteur->publier($this->moteur->preparer($t, $this->admin), $this->admin);
    jouer($p1, fn () => 2);   // tous les vainqueurs : 2-0 → égalité parfaite sur les deux critères
    $this->moteur->preparer($t, $this->admin);
    expect(DecisionQualification::where('phase_id', $p1->id)->where('decision', 'protegee')->count())->toBe(4);
    $sel = $p1->fresh()->regles['selection'];
    expect($sel['criteres'])->toBe(['buts_marques', 'buts_encaisses', 'tirage_au_sort']);
    $frontiere = DecisionQualification::where('phase_id', $p1->id)->where('decision', 'protegee')->get()->first(fn ($d) => str_contains($d->explication, 'Devant'));
    expect($frontiere->explication)->toContain('tirage au sort');
});

test('configuration incohérente refusée : Challenge 24 lancé avec 16 équipes', function () {
    $t = tournoiChallenge(16);
    expect(fn () => $this->moteur->preparer($t, $this->admin))->toThrow(ValidationException::class, 'Configuration incohérente');
    $v = Etapes::valider(Etapes::challenge24(), 16);
    expect($v['ok'])->toBeFalse()->and(implode(' ', $v['erreurs']))->toContain('deux protégées se rencontreraient');
    $bad = Etapes::challenge24();
    $bad[3]['paires'] = '1-2, 1-3';
    expect(implode(' ', Etapes::valider($bad, 24)['erreurs']))->toContain('tableau fixe');
});

test('résultat modifié après la clôture : aucune requalification silencieuse ; rouvrir avec motif', function () {
    $t = tournoiChallenge(24);
    $p1 = $this->moteur->publier($this->moteur->preparer($t, $this->admin), $this->admin);
    jouer($p1, fn ($f) => 3);
    $this->moteur->preparer($t, $this->admin);   // clôture du 1er tour
    $avant = DecisionQualification::where('phase_id', $p1->id)->orderBy('equipe_id')->pluck('decision', 'equipe_id')->all();
    $f = Fixture::where('phase_id', $p1->id)->first();
    $f->update(['score_domicile' => 0, 'score_exterieur' => 4]);   // correction d'un résultat
    expect(fn () => $this->moteur->preparer($t, $this->admin))->toThrow(ValidationException::class, 'a changé après la clôture');
    expect(DecisionQualification::where('phase_id', $p1->id)->orderBy('equipe_id')->pluck('decision', 'equipe_id')->all())->toBe($avant)
        ->and(JournalCompetition::where('action', 'incoherence')->exists())->toBeTrue();

    $this->moteur->rouvrir($p1->fresh(), $this->admin, 'Erreur de saisie du score corrigée');
    $this->moteur->preparer($t, $this->admin);
    expect(DecisionQualification::where('phase_id', $p1->id)->where('equipe_id', $f->equipe_exterieur_id)->value('decision'))->toBeIn(['qualifiee', 'protegee'])
        ->and(JournalCompetition::where('action', 'tour_rouvert')->first()->details)->toContain('Erreur de saisie');
    // L'étape suivante publiée : on ne rouvre plus
    $this->moteur->publier($this->moteur->brouillon($t), $this->admin);
    expect(fn () => $this->moteur->rouvrir($p1->fresh(), $this->admin, 'Trop tard maintenant'))->toThrow(ValidationException::class);
});

test('match nul en quarts : tirs au but exigés avant les demi-finales', function () {
    $t = tournoiChallenge(24);
    foreach ([1, 2] as $k) {
        jouer($this->moteur->publier($this->moteur->preparer($t, $this->admin), $this->admin));
    }
    $p3 = $this->moteur->publier($this->moteur->preparer($t, $this->admin), $this->admin);
    jouer($p3);
    Fixture::where('phase_id', $p3->id)->first()->update(['score_domicile' => 2, 'score_exterieur' => 2]);
    expect(fn () => $this->moteur->preparer($t, $this->admin))->toThrow(ValidationException::class, 'tirs au but');
});

test('format personnalisé : 12 équipes, 2 qualifiées directement pour les demi-finales protégées', function () {
    $etapes = [
        ['nom' => 'Premier tour', 'entrantes' => ['inscrites'], 'appariement' => 'tirage', 'qualification_directe' => true, 'nombre_directes' => 2, 'criteres_directes' => ['buts_marques']],
        ['nom' => 'Barrages', 'type' => 'barrage', 'entrantes' => ['vainqueurs'], 'appariement' => 'tirage'],
        ['nom' => 'Demi-finales', 'type' => 'demi_finale', 'entrantes' => ['vainqueurs', 'protegees'], 'appariement' => 'tirage_protege'],
        ['nom' => 'Finale', 'type' => 'finale', 'entrantes' => ['vainqueurs'], 'appariement' => 'tableau', 'paires' => '1-2'],
    ];
    $v = Etapes::valider($etapes, 12);
    expect($v['erreurs'])->toBe([])->and(collect($v['plan'])->pluck('matchs')->all())->toBe([6, 2, 2, 1]);
    $t = tournoiChallenge(12, ['mode_elimination' => 'personnalise', 'etapes' => $etapes]);
    for ($k = 0; $k < 4; $k++) {
        jouer($this->moteur->publier($this->moteur->preparer($t, $this->admin), $this->admin), fn ($f) => $f->id % 5 + 1);
    }
    expect($this->moteur->terminer($t, $this->admin))->not->toBeNull()
        ->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(11);
});
