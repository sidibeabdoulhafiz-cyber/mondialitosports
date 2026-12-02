<?php

use App\Filament\Pages\TournoisPasses;
use App\Models\But;
use App\Models\Classement;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\NotificationPush;
use App\Models\Sportif;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\ArchiveTournoi;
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
        ->callAction('nouveau', ['nom' => 'Mondialito Toumodi 2023', 'date_debut' => '2023-12-10', 'date_fin' => '2023-12-20', 'format_competition' => 'poules'])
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

    $page->callAction('publier');
    expect($t->fresh()->statut->value)->toBe('termine')->and(NotificationPush::count())->toBe($notifs);
    $this->get(route('tournois.show', $t))->assertOk();
    $this->get(route('tournois.phase-finale', $t))->assertOk()->assertSee('Lions')->assertSee('Éléphants');
    $this->get(route('tournois.statistiques', $t))->assertOk()->assertSee('Koffi Yao');
    Mail::assertNothingSent();
});

test('saisie rapide : lignes incomprises signalées, match ajouté un par un', function () {
    $t = app(ArchiveTournoi::class)->creer(['nom' => 'Coupe 2022', 'date_debut' => '2022-05-01']);
    $r = app(ArchiveTournoi::class)->importer($t, "[Poule A]\nLions contre Aigles\n[Quart]\nLions 1-0 Aigles");
    expect($r['matchs'])->toBe(1)->and($r['erreurs'])->toHaveKey(2);

    Livewire::test(TournoisPasses::class)->set('tournoiId', $t->id)->callAction('ajouterMatch', [
        'phase' => 'nouvelle_poule', 'nouvelle_poule' => 'B', 'equipe_domicile_id' => app(ArchiveTournoi::class)->equipe($t, 'Gazelles')->id,
        'equipe_exterieur_id' => app(ArchiveTournoi::class)->equipe($t, 'Buffles')->id, 'score_domicile' => 2, 'score_exterieur' => 2,
        'jour' => '2022-05-02', 'heure' => '15:30',
    ])->assertHasNoActionErrors();
    $f = Fixture::where('tournoi_id', $t->id)->whereNotNull('poule_id')->latest('id')->first();
    expect($f->poule->nom)->toBe('Poule B')->and($f->date_planifie->format('d/m/Y H:i'))->toBe('02/05/2022 15:30');
});
