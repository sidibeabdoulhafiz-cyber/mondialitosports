<?php

use App\Filament\Pages\TournoisPasses;
use App\Models\But;
use App\Models\Classement;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\NotificationPush;
use App\Models\Poule;
use App\Models\Sportif;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\ArchiveTournoi;
use App\Support\Editions\Edition9;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->actingAs($this->admin = User::where('role', 'admin')->firstOrFail());
});

test('saisie d’un tournoi passé : poules, phase finale, scores, buteurs, sans alerte, publié à la fin', function () {
    $notifs = NotificationPush::count();
    $page = Livewire::test(TournoisPasses::class)
        ->callAction('nouveau', ['nom' => 'Mondialito Toumodi 2023', 'numero_edition' => 6, 'date_debut' => '2023-12-10', 'date_fin' => '2023-12-20', 'format_competition' => 'poules'])
        ->assertHasNoActionErrors();
    $t = Tournoi::where('nom', 'Mondialito Toumodi 2023')->firstOrFail();
    expect($t->est_archive)->toBeTrue()->and($t->statut->value)->toBe('brouillon');

    $page->set('tournoiId', $t->id)->callAction('saisieRapide', ['texte' => <<<'TXT'
[Poule A]
Lions 2-1 Aigles | 10/12/2023 16:00
Aigles 0-0 Buffles
Lions 3-0 Buffles
[Poule B]
Éléphants 1-0 Panthères | 11/12/2023
Panthères 2-2 Gazelles
Éléphants 4-1 Gazelles
[Demi-finales]
Lions 1-1 Panthères (4-3 tab)
Éléphants 2-0 Aigles
[3e place]
Panthères 1-0 Aigles
[Finale]
Lions 2-1 Éléphants | 20/12/2023 17:00
TXT])->assertHasNoActionErrors();

    $t->refresh();
    expect(Equipe::where('tournoi_id', $t->id)->count())->toBe(6)
        ->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(10)
        ->and($t->champion?->nom)->toBe('Lions')
        ->and(Croisement::where('tournoi_id', $t->id)->count())->toBe(4)
        ->and(Classement::where('tournoi_id', $t->id)->orderBy('rang')->first()?->equipe?->nom)->toBe('Lions');
    $demi = Fixture::where('tournoi_id', $t->id)->whereHas('phase', fn ($q) => $q->where('type', 'demi_finale'))->first();
    expect($demi->tab_domicile)->toBe(4)->and($demi->vainqueurId())->toBe(Equipe::where('nom', 'Lions')->where('tournoi_id', $t->id)->value('id'));

    // Ressaisir un match le met à jour (pas de doublon)
    app(ArchiveTournoi::class)->importer($t, "[Poule A]\nLions 2-2 Aigles");
    expect(Fixture::where('tournoi_id', $t->id)->count())->toBe(10);

    // Buteurs de la finale : joueurs créés, carrière rattachée
    $finale = Fixture::where('tournoi_id', $t->id)->whereHas('phase', fn ($q) => $q->where('type', 'finale'))->first();
    $lions = $finale->equipe_domicile_id;
    $page->callAction('evenements', ['buts' => [
        ['equipe_id' => $lions, 'joueur' => 'Koffi Yao', 'minute' => 12, 'type' => 'normal'],
        ['equipe_id' => $lions, 'joueur' => 'Koffi Yao', 'minute' => null, 'type' => 'penalty'],
        ['equipe_id' => $finale->equipe_exterieur_id, 'joueur' => 'Ali Traoré', 'minute' => 80, 'type' => 'normal'],
    ], 'cartons' => []], ['match' => $finale->id])->assertHasNoActionErrors();
    expect(But::where('fixture_id', $finale->id)->count())->toBe(3)
        ->and(Sportif::where('nom', 'Yao')->exists())->toBeTrue();

    // Rien de visible ni d'alerte avant publication
    auth()->logout();
    $this->get(route('tournois.show', $t))->assertNotFound();
    expect(NotificationPush::count())->toBe($notifs);
    $this->actingAs($this->admin);

    // Lot 81 : chaque but doit avoir son buteur avant la publication
    $page->callAction('publier', ['buteurs' => 'exiger'])->assertNotified('Publication impossible');
    expect($t->fresh()->statut->value)->toBe('brouillon');
    foreach (app(ArchiveTournoi::class)->butsAAttribuer($t) as $l) {
        $f = $l['match'];
        $buts = [];
        foreach ([[$f->equipe_domicile_id, $f->score_domicile], [$f->equipe_exterieur_id, $f->score_exterieur]] as [$id, $n]) {
            for ($i = 0; $i < $n; $i++) {
                $buts[] = ['equipe_id' => $id, 'joueur' => 'Buteur '.$id, 'type' => 'normal'];
            }
        }
        app(ArchiveTournoi::class)->evenements($f, $buts);
    }

    $page->callAction('publier');
    expect($t->fresh()->statut->value)->toBe('termine')->and(NotificationPush::count())->toBe($notifs);
    $this->get(route('tournois.show', $t))->assertOk();
    $this->get(route('tournois.phase-finale', $t))->assertOk()->assertSee('Lions')->assertSee('Éléphants');
    $this->get(route('tournois.statistiques', $t))->assertOk()->assertSee('Koffi Yao');
    Mail::assertNothingSent();
});

test('saisie avec des boutons : poules, équipes, scores des affiches, phase finale ; score inconnu permis', function () {
    $t = app(ArchiveTournoi::class)->creer(['nom' => 'Coupe 2022', 'date_debut' => '2022-05-01', 'numero_edition' => 3]);
    $page = Livewire::test(TournoisPasses::class)->assertSee('Coupe 2022')->call('ouvrir', $t->id)
        ->set('nouvellePoule', 'A')->call('ajouterPoule')->call('ajouterPoule');   // A puis B
    $a = Poule::where('tournoi_id', $t->id)->where('nom', 'Poule A')->firstOrFail();
    $page->set("nouvelleEquipe.{$a->id}", 'Lions, Aigles, Buffles')->call('ajouterEquipe', $a->id);
    expect(Equipe::where('poule_id', $a->id)->count())->toBe(3);

    // 3 affiches proposées ; on saisit un score et une date, une autre sans score
    [$lions, $aigles, $buffles] = [Equipe::where('nom', 'Lions')->first(), Equipe::where('nom', 'Aigles')->first(), Equipe::where('nom', 'Buffles')->first()];
    $page->set('etape', 'matchs')->assertSee('Buffles');
    $cle = collect([$aigles->id, $lions->id])->sort()->values();
    $ordre = Equipe::where('poule_id', $a->id)->orderBy('nom')->pluck('id')->all();   // Aigles, Buffles, Lions
    $k = 'p'.$a->id.'-'.$ordre[0].'-'.$ordre[2];
    $page->set("saisie.$k", ['sd' => 1, 'se' => 3, 'td' => null, 'te' => null, 'jour' => '2022-05-02', 'heure' => '15:30'])->call('enregistrer', $k);
    $f = Fixture::where('poule_id', $a->id)->firstOrFail();
    expect($f->statut->value)->toBe('termine')->and($f->score_exterieur)->toBe(3)->and($f->date_planifie->format('d/m/Y H:i'))->toBe('02/05/2022 15:30');
    $k2 = 'p'.$a->id.'-'.$ordre[0].'-'.$ordre[1];
    $page->set("saisie.$k2", ['sd' => null, 'se' => null, 'jour' => '2022-05-03'])->call('enregistrer', $k2);
    expect(Fixture::where('poule_id', $a->id)->count())->toBe(2)
        ->and(Classement::where('poule_id', $a->id)->orderBy('rang')->first()->equipe_id)->toBe($lions->id);

    // Phase finale : finale avec tirs au but → champion
    $page->set('etape', 'finale')->set('nouveauKo.finale', ['a' => $lions->id, 'b' => $aigles->id, 'sd' => 1, 'se' => 1, 'td' => 5, 'te' => 4])->call('ajouterKo', 'finale');
    expect($t->fresh()->champion_id)->toBe($lions->id);
});

test('9e édition du Mondialito : poules, 24 matchs de poule, tableau final et champion Tiassalé, en brouillon', function () {
    $t = Edition9::creer();
    expect($t->numero_edition)->toBe(9)->and($t->statut->value)->toBe('brouillon')
        ->and($t->equipes()->count())->toBe(16)->and(Poule::where('tournoi_id', $t->id)->count())->toBe(4)
        ->and(Fixture::where('tournoi_id', $t->id)->whereNotNull('poule_id')->count())->toBe(24)
        ->and($t->champion->nom)->toBe('Tiassalé')
        ->and(Croisement::where('tournoi_id', $t->id)->whereNotNull('gagnant_id')->count())->toBe(7)
        ->and(Edition9::creer())->toBeNull();   // pas de doublon
    Livewire::test(TournoisPasses::class)->assertSee('Tournoi Mondialito Toumodi 2026')->call('ouvrir', $t->id)->assertSee('Taabo');
});
