<?php

use App\Livewire\Gestion\VerifierFiche;
use App\Models\But;
use App\Models\Carton;
use App\Models\FicheCochee;
use App\Models\Fixture;
use App\Models\User;
use App\Services\ArchiveTournoi;
use App\Services\FicheCocheePdf;
use App\Services\ResumeMatch;
use App\Services\VerificationFiche;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->match = Fixture::whereNotNull('equipe_domicile_id')->whereNotNull('equipe_exterieur_id')->where('statut', 'termine')->firstOrFail();
});

/** Valeurs de lecture : 1 pour les cases données [[joueur, type, rang], …], 0 ailleurs. */
function lectureLot83(FicheCochee $fiche, array $cochees): array
{
    $rang = [];

    return array_map(function ($c) use ($cochees, &$rang) {
        $n = $rang[$c['j'].$c['k']] = ($rang[$c['j'].$c['k']] ?? -1) + 1;

        return in_array([$c['j'], $c['k'], $n], $cochees, true) ? 0.35 : 0.01;
    }, $fiche->layout['cases']);
}

test('fiche à cocher : une page A4 paysage, joueurs et cases ; réservée à l’administration et au gestionnaire', function () {
    $this->actingAs($this->admin)->get(route('gestion.match.fiche', $this->match))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')->assertSee('/MediaBox [0 0 841.89 595.28]', false)->assertSee('/Count 1', false);
    $fiche = FicheCochee::where('fixture_id', $this->match->id)->sole();
    $cases = collect($fiche->layout['cases']);
    expect($fiche->layout['marqueurs'])->toHaveCount(4)
        ->and($cases->pluck('k')->unique()->sort()->values()->all())->toBe(['buts', 'csc', 'j', 'j2', 'pen', 'r'])
        ->and($cases->where('k', 'buts')->groupBy('j')->first())->toHaveCount(FicheCocheePdf::BUTS)
        ->and($cases->pluck('e')->unique()->sort()->values()->all())->toBe(collect([$this->match->equipe_domicile_id, $this->match->equipe_exterieur_id])->sort()->values()->all());

    // Même effectif : même fiche (pas de doublon) ; le gestionnaire attitré y a accès, un spectateur non
    $this->get(route('gestion.match.fiche', $this->match))->assertOk();
    expect(FicheCochee::where('fixture_id', $this->match->id)->count())->toBe(1);
    $g = User::factory()->create(['role' => 'gestionnaire']);
    $this->match->update(['gestionnaire_id' => $g->id]);
    $this->actingAs($g)->get(route('gestion.match.fiche', $this->match))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('gestion.match.fiche', $this->match))->assertForbidden();
});

test('vérification : la fiche cochée concorde avec le match, sinon les écarts sont listés', function () {
    [, $fiche] = app(FicheCocheePdf::class)->generer($this->match, $this->admin->id);
    $cochees = But::where('fixture_id', $this->match->id)->get()->groupBy('joueur_id')->flatMap(fn ($g, $j) => $g->values()->map(fn ($b, $i) => [(int) $j, ($b->type?->value ?? 'normal') === 'csc' ? 'csc' : 'buts', $i]))->values()->all();
    $penalties = But::where('fixture_id', $this->match->id)->where('type', 'penalty')->get()->groupBy('joueur_id')->flatMap(fn ($g, $j) => $g->values()->map(fn ($b, $i) => [(int) $j, 'pen', $i]))->all();
    $cartons = Carton::where('fixture_id', $this->match->id)->get()->map(fn ($c) => [(int) $c->joueur_id, ['jaune' => 'j', 'jaune_rouge' => 'j2', 'rouge' => 'r'][$c->type->value], 0])->all();
    $valeurs = lectureLot83($fiche, array_merge($cochees, $penalties, $cartons));

    $r = app(VerificationFiche::class)->verifier($fiche, $valeurs, $this->admin);
    expect($r['conforme'])->toBeTrue()->and($r['score_fiche'])->toBe([(int) $this->match->score_domicile, (int) $this->match->score_exterieur])
        ->and($fiche->fresh()->verifiee_at)->not->toBeNull();

    // Un carton jaune de trop sur la fiche
    $joueur = $fiche->layout['cases'][0]['j'];
    $r = app(VerificationFiche::class)->verifier($fiche, lectureLot83($fiche, array_merge($cochees, $penalties, $cartons, [[$joueur, 'j', 0]])), $this->admin);
    expect($r['conforme'])->toBeFalse()->and($r['ecarts'][0])->toContain('1 carton jaune coché sur la fiche, 0 enregistré')
        ->and($fiche->fresh()->verifiee_at)->toBeNull();

    expect(fn () => app(VerificationFiche::class)->verifier($fiche, [0.5, 0.1]))->toThrow(InvalidArgumentException::class);
});

test('page « Vérifier la fiche » : lecture envoyée, résultat affiché ; fiche d’un autre match refusée', function () {
    $this->actingAs($this->admin);
    $page = Livewire::test(VerifierFiche::class, ['fixture' => $this->match])->assertSee('Aucune fiche n’a encore été imprimée');
    [, $fiche] = app(FicheCocheePdf::class)->generer($this->match, $this->admin->id);
    $autre = Fixture::whereKeyNot($this->match->id)->whereNotNull('equipe_domicile_id')->whereNotNull('equipe_exterieur_id')->firstOrFail();
    [, $ficheAutre] = app(FicheCocheePdf::class)->generer($autre, $this->admin->id);

    Livewire::test(VerifierFiche::class, ['fixture' => $this->match])->assertSee('Prendre la photo de la fiche')
        ->call('comparer', $ficheAutre->code, [])->assertSet('resultat.erreur', 'Cette fiche appartient à un autre match.')
        ->call('comparer', $fiche->code, lectureLot83($fiche, []))->assertSee('écart(s) entre la fiche et le match');
});

test('résumé du match : PDF A4 public après le match, affiche épurée, « Buteur inconnu »', function () {
    $f = $this->match;
    $this->get(route('visuels.match.resume', $f))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('visuels.match', [$f->id, 'affiche']))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->get(route('tournois.match', [$f->tournoi, $f]))->assertSee('Résumé à imprimer (PDF)');

    $avenir = Fixture::where('statut', '!=', 'termine')->whereNotNull('equipe_domicile_id')->firstOrFail();
    $this->get(route('visuels.match.resume', $avenir))->assertNotFound();

    $inconnu = app(ArchiveTournoi::class)->joueurInconnu($f->equipeDomicile);
    But::create(['fixture_id' => $f->id, 'joueur_id' => $inconnu->id, 'equipe_id' => $f->equipe_domicile_id, 'type' => 'normal']);
    But::create(['fixture_id' => $f->id, 'joueur_id' => $inconnu->id, 'equipe_id' => $f->equipe_domicile_id, 'type' => 'normal']);
    expect(app(ResumeMatch::class)->buteurs($f->fresh())[$f->equipe_domicile_id])->toContain('Buteur inconnu ×2');
});
