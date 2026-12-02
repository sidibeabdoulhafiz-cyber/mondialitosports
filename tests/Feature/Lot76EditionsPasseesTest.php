<?php

use App\Filament\Pages\TournoisPasses;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Poule;
use App\Models\Qualification;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\ArchiveTournoi;
use App\Support\Editions\Edition9;
use App\Support\SchemaTournoi;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->actingAs($this->admin = User::where('role', 'admin')->firstOrFail());
});

test('édition passée : classements recalculés, qualifiées enregistrées, poules jamais changées par un import', function () {
    $t = Edition9::creer();
    $taabo = Equipe::where('tournoi_id', $t->id)->where('nom', 'Taabo')->firstOrFail();
    $poule = $taabo->poule_id;

    // Les qualifiées = équipes du premier tour de la phase finale (8)
    expect(Qualification::where('tournoi_id', $t->id)->count())->toBe(8);

    // Un import qui place Taabo dans une autre poule ne la déplace pas
    app(ArchiveTournoi::class)->importer($t, "[Poule D]\nTaabo 9-0 Tiassalé");
    expect($taabo->fresh()->poule_id)->toBe($poule);

    // Le classement en direct est affiché à l'étape des matchs, avec les qualifiées
    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)->set('etape', 'matchs')
        ->assertViewHas('classements')->assertViewHas('qualifiees', fn ($q) => count($q) === 8);
});

test('page publique « comment se joue » d’une édition terminée : vraies poules, vrais scores, champion', function () {
    $t = Edition9::creer();
    $s = SchemaTournoi::pour($t);
    expect($s['reel'])->toBeTrue()->and($s['champion'])->toBe('Tiassalé')
        ->and($s['poulesReelles'])->toHaveCount(4)
        ->and(collect($s['poulesReelles'])->flatMap(fn ($p) => $p['lignes'])->where('qualifie', true)->count())->toBe(8);

    app(ArchiveTournoi::class)->publier($t, $this->admin);
    auth()->logout();
    $this->get(route('tournois.schema', $t))->assertOk()->assertSee('Tiassalé')->assertSee('Taabo')->assertSee('Champion');
    // L'aperçu sans menu est réservé aux admins
    $this->get(route('tournois.schema', $t).'?apercu=1')->assertOk()->assertSee('id="contenu"', false);
    $this->actingAs($this->admin)->get(route('tournois.schema', $t).'?apercu=1')->assertOk()->assertDontSee('id="contenu"', false)->assertSee('msApercu');
});

test('suppression d’une édition passée (et seulement des éditions passées)', function () {
    $t = Edition9::creer();
    Livewire::test(TournoisPasses::class)->set('tournoiId', $t->id)
        ->callAction('supprimerEdition', ['confirmation' => 'SUPPRIMER'])->assertHasNoActionErrors();
    expect(Tournoi::find($t->id))->toBeNull()
        ->and(Equipe::where('tournoi_id', $t->id)->count())->toBe(0)
        ->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(0)
        ->and(Poule::where('tournoi_id', $t->id)->count())->toBe(0);

    $actif = Tournoi::where('est_archive', false)->firstOrFail();
    expect(fn () => app(ArchiveTournoi::class)->supprimer($actif, $this->admin))->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect(Tournoi::find($actif->id))->not->toBeNull();
});

test('équipe déplacée par une ancienne saisie : remise dans sa poule à l’ouverture, ses scores comptent au classement', function () {
    $t = Edition9::creer();
    $f = Fixture::where('tournoi_id', $t->id)->whereNotNull('poule_id')->orderBy('id')->firstOrFail();
    $autre = Poule::where('tournoi_id', $t->id)->where('id', '!=', $f->poule_id)->firstOrFail();
    Equipe::whereKey($f->equipe_domicile_id)->update(['poule_id' => $autre->id]);   // ce que faisait l'ancien import
    $f->forceFill(['score_domicile' => 3, 'score_exterieur' => 0, 'statut' => 'termine'])->save();
    expect(\App\Models\Classement::where('equipe_id', $f->equipe_domicile_id)->where('poule_id', $f->poule_id)->value('points'))->not->toBe(3);

    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id);
    expect(Equipe::find($f->equipe_domicile_id)->poule_id)->toBe($f->poule_id)
        ->and(\App\Models\Classement::where('equipe_id', $f->equipe_domicile_id)->where('poule_id', $f->poule_id)->value('points'))->toBeGreaterThanOrEqual(3)
        ->and(\App\Models\Classement::where('equipe_id', $f->equipe_domicile_id)->where('poule_id', $autre->id)->exists())->toBeFalse();
});

test('phase finale d’une édition passée : vainqueur coché si score inconnu, conservé à l’enregistrement, champion', function () {
    $t = Edition9::creer();
    $finale = Fixture::where('tournoi_id', $t->id)->whereHas('phase', fn ($q) => $q->where('type', 'finale'))->firstOrFail();
    $page = Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)->set('etape', 'finale')->assertSee('Champion');

    // Enregistrer la date seule ne fait pas perdre le vainqueur connu
    $page->set("saisie.f{$finale->id}.jour", '2026-08-30')->call('enregistrer', 'f'.$finale->id);
    expect($t->fresh()->champion->nom)->toBe('Tiassalé');

    // Cocher l'autre équipe (score inconnu) change le vainqueur et le champion
    $autre = $finale->equipe_domicile_id === $t->champion_id ? $finale->equipe_exterieur_id : $finale->equipe_domicile_id;
    $page->set("saisie.f{$finale->id}.g", $autre)->call('enregistrer', 'f'.$finale->id);
    expect($t->fresh()->champion_id)->toBe($autre);

    // Un score l'emporte sur la case cochée
    $page->set("saisie.f{$finale->id}.sd", 0)->set("saisie.f{$finale->id}.se", 0)->set("saisie.f{$finale->id}.td", 5)->set("saisie.f{$finale->id}.te", 4)->call('enregistrer', 'f'.$finale->id);
    expect($t->fresh()->champion_id)->toBe($finale->equipe_domicile_id);
});

test('inscription : plus de case « président » dans le formulaire, la demande se fait depuis Mon espace', function () {
    auth()->logout();
    $this->get(route('register'))->assertOk()->assertDontSee('je_suis_president', false)->assertSee('Mon espace');
});
