<?php

use App\Filament\Pages\TournoisPasses;
use App\Models\Classement;
use App\Models\Distinction;
use App\Models\Fixture;
use App\Models\Poule;
use App\Models\User;
use App\Services\ArchiveTournoi;
use Livewire\Livewire;

/**
 * Parcours complet d'une édition passée, comme l'administration la saisit : la poule C réelle de la 9e édition
 * (Chicago 7, Djekanou 4, Moubarack 4, Denguele 1) et une phase finale, puis toutes les pages publiques.
 */
beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $s = app(ArchiveTournoi::class);
    $this->t = $s->creer(['nom' => 'Tournoi Mondialito Toumodi 2025', 'numero_edition' => 9, 'date_debut' => '2025-11-20', 'date_fin' => '2025-12-20']);
    $texte = <<<'TXT'
[Poule C]
Chicago 1-0 Denguele | 22/11/2025 16:00
Djekanou 1-1 Denguele | 25/11/2025 16:00
Chicago 1-0 Djekanou | 28/11/2025 16:00
Moubarack 1-0 Denguele | 29/11/2025 16:00
Chicago 0-0 Moubarack | 02/12/2025 16:00
Djekanou 1-0 Moubarack | 03/12/2025 16:00

[Poule D]
Tiassalé 2-0 Favelas
UJSB 1-1 EP2SO
Tiassalé 1-0 UJSB
Favelas 0-2 EP2SO
Tiassalé 3-1 EP2SO
Favelas 1-0 UJSB

[Demi-finales]
Chicago 1-2 EP2SO
Tiassalé 1-1 Djekanou (4-3 tab)

[Finale]
Tiassalé 2-0 EP2SO | 20/12/2025 17:00
TXT;
    $this->rapport = $s->importer($this->t, $texte);
    $s->finaliser($this->t);
});

test('la saisie rapide enregistre tous les matchs, sans erreur', function () {
    expect($this->rapport['erreurs'])->toBe([])
        ->and($this->rapport['matchs'])->toBe(15)
        ->and(Fixture::where('tournoi_id', $this->t->id)->where('statut', 'termine')->count())->toBe(15);
});

test('classement de la poule C identique au visuel officiel', function () {
    $c = Poule::where('tournoi_id', $this->t->id)->where('nom', 'Poule C')->firstOrFail();
    $lignes = Classement::where('poule_id', $c->id)->with('equipe')->orderBy('rang')->get()
        ->map(fn ($l) => [$l->equipe->nom, $l->points, $l->joue, $l->gagne, $l->nul, $l->defaite, $l->but_marque, $l->but_encaisse, $l->difference_but])->all();
    expect($lignes)->toBe([
        ['Chicago', 7, 3, 2, 1, 0, 2, 0, 2],
        ['Djekanou', 4, 3, 1, 1, 1, 2, 2, 0],
        ['Moubarack', 4, 3, 1, 1, 1, 1, 1, 0],
        ['Denguele', 1, 3, 0, 1, 2, 1, 3, -2],
    ]);
});

test('champion, finaliste, qualifiées et tirs au but', function () {
    $t = $this->t->fresh();
    expect($t->champion?->nom)->toBe('Tiassalé');
    $demi = Fixture::where('tournoi_id', $t->id)->whereHas('equipeDomicile', fn ($q) => $q->where('nom', 'Tiassalé'))
        ->whereHas('equipeExterieur', fn ($q) => $q->where('nom', 'Djekanou'))->firstOrFail();
    expect($demi->vainqueurId())->toBe((int) $demi->equipe_domicile_id)->and($demi->texteTirsAuBut())->toBe('Pen 4-3');
});

test('buteurs : un but de trop est refusé, puis publication et pages publiques complètes', function () {
    $s = app(ArchiveTournoi::class);
    $finale = Fixture::where('tournoi_id', $this->t->id)->whereHas('phase', fn ($q) => $q->where('type', 'finale'))->firstOrFail();
    $tia = $finale->equipe_domicile_id;
    expect(fn () => $s->evenements($finale, [
        ['equipe_id' => $tia, 'joueur' => 'Koffi Yao', 'minute' => 10, 'type' => 'normal'],
        ['equipe_id' => $tia, 'joueur' => 'Koffi Yao', 'minute' => 50, 'type' => 'normal'],
        ['equipe_id' => $tia, 'joueur' => 'Bamba Ali', 'minute' => 80, 'type' => 'normal'],
    ]))->toThrow(InvalidArgumentException::class);
    $s->evenements($finale, [
        ['equipe_id' => $tia, 'joueur' => 'Koffi Yao', 'minute' => 10, 'type' => 'normal'],
        ['equipe_id' => $tia, 'joueur' => 'Koffi Yao', 'minute' => 50, 'type' => 'penalty'],
    ]);

    // Publication : les autres buts vont au « joueur inconnu »
    Livewire::actingAs($this->admin)->test(TournoisPasses::class, ['tournoiId' => $this->t->id])
        ->callAction('publier', ['buteurs' => 'inconnu'])->assertHasNoActionErrors();
    $t = $this->t->fresh();
    expect($t->statut->value)->toBe('termine');

    $this->get(route('tournois.show', $t))->assertOk()->assertSee('Tiassalé');
    $this->get(route('tournois.classements', $t))->assertOk()->assertSeeInOrder(['Chicago', 'Djekanou', 'Moubarack', 'Denguele']);
    $this->get(route('tournois.phase-finale', $t))->assertOk()->assertSee('EP2SO')->assertSee('Pen 4-3');
    $this->get(route('tournois.statistiques', $t))->assertOk()->assertSee('Koffi Yao')->assertDontSee('Joueur 1');
    $this->get(route('tournois.matchs', [$t, 'vue' => 'resultats']))->assertOk()->assertSee('Chicago');
    $this->get(route('tournois.match', [$t, $finale]))->assertOk()->assertSee('Koffi Yao');
    // Demi-finale sans buteur saisi : ses buts sont au « joueur inconnu », affichés « Buteur inconnu »
    $demi = Fixture::where('tournoi_id', $t->id)->whereHas('equipeExterieur', fn ($q) => $q->where('nom', 'EP2SO'))
        ->whereHas('phase', fn ($q) => $q->where('type', 'demi_finale'))->firstOrFail();
    $this->get(route('tournois.match', [$t, $demi]))->assertOk()->assertSee('Buteur inconnu');
    $this->get(route('historique'))->assertOk()->assertSee($t->nom)->assertSee('Tiassalé');
});

test('publier met l’édition dans l’historique et le palmarès, sans autre écran à passer', function () {
    $s = app(ArchiveTournoi::class);
    $finale = Fixture::where('tournoi_id', $this->t->id)->whereHas('phase', fn ($q) => $q->where('type', 'finale'))->firstOrFail();
    $s->evenements($finale, [['equipe_id' => $finale->equipe_domicile_id, 'joueur' => 'Koffi Yao', 'minute' => 10, 'type' => 'normal'],
        ['equipe_id' => $finale->equipe_domicile_id, 'joueur' => 'Koffi Yao', 'minute' => 50, 'type' => 'normal']]);
    $s->publier($this->t, $this->admin, 'inconnu');

    $types = Distinction::where('tournoi_id', $this->t->id)->validees()->with(['equipe', 'joueur'])->get()
        ->mapWithKeys(fn ($d) => [$d->type?->value ?? $d->type => $d->joueur ? trim($d->joueur->prenom.' '.$d->joueur->nom) : $d->equipe?->nom])->all();
    expect($types)->toMatchArray(['champion' => 'Tiassalé', 'finaliste' => 'EP2SO', 'meilleur_buteur' => 'Koffi Yao']);

    $this->get(route('historique'))->assertOk()->assertSee('Tournoi Mondialito Toumodi 2025')->assertSee('Champion : Tiassalé')->assertSee('Koffi Yao');
    $this->get(route('palmares'))->assertOk()->assertSee('Tiassalé');

    // Republier après une correction : le palmarès suit (pas de doublon)
    $s->publier($this->t->fresh(), $this->admin, 'laisser');
    expect(Distinction::where('tournoi_id', $this->t->id)->where('type', 'champion')->count())->toBe(1);
});
