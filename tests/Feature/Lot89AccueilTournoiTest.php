<?php

use App\Filament\Resources\DiaposTournoi\Pages\ManageDiaposTournoi;
use App\Filament\Resources\ThemesTournoi\Pages\ManageThemesTournoi;
use App\Models\DiapoTournoi;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\ThemeTournoi;
use App\Models\Tournoi;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->t = Tournoi::create(['nom' => 'Coupe de la Lagune', 'description' => 'x', 'date_debut' => now()->subDays(2), 'date_fin' => now()->addDays(20),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'en_cours']);
    $ph = Phase::create(['tournoi_id' => $this->t->id, 'nom' => 'Phase de groupes', 'type' => 'groupes', 'ordre' => 1, 'type_croisement' => 'tirage', 'statut' => 'en_cours']);
    $a = Equipe::create(['tournoi_id' => $this->t->id, 'nom' => 'Lions de Kokumbo', 'statut' => 'approuve']);
    $b = Equipe::create(['tournoi_id' => $this->t->id, 'nom' => 'Aigles de Toumodi', 'statut' => 'approuve']);
    $this->joue = Fixture::create(['tournoi_id' => $this->t->id, 'phase_id' => $ph->id, 'equipe_domicile_id' => $a->id, 'equipe_exterieur_id' => $b->id,
        'date_planifie' => now()->subDay(), 'statut' => 'termine', 'score_domicile' => 3, 'score_exterieur' => 1]);
    $this->prochain = Fixture::create(['tournoi_id' => $this->t->id, 'phase_id' => $ph->id, 'equipe_domicile_id' => $b->id, 'equipe_exterieur_id' => $a->id,
        'date_planifie' => now()->addDays(3)->setTime(16, 30), 'statut' => 'planifie']);
});

test('accueil du tournoi : carrousel automatique (résultats, à venir), tuiles et cartes de match', function () {
    $diapos = DiapoTournoi::pourAccueil($this->t);
    expect($diapos->pluck('etiquette')->all())->toBe(['Résultat', 'À venir'])
        ->and($diapos[0]['titre'])->toBe('Lions de Kokumbo – Aigles de Toumodi')
        ->and($diapos[0]['lien'])->toBe(route('tournois.match', [$this->t, $this->joue]));

    $this->get(route('tournois.show', $this->t))->assertOk()
        ->assertSee('aria-label="À la une du tournoi"', false)
        ->assertSee('Voir le résumé')->assertSee('16:30')
        ->assertSee('Derniers résultats')->assertSee('Classements')
        // Barre du haut : le tournoi comme une application ; retour au site discret (dans « Plus »)
        ->assertSee('Coupe de la Lagune : accueil du tournoi')->assertSee('Site Mondialito Sports');
});

test('les diapositives réglées dans l’administration remplacent le carrousel automatique', function () {
    DiapoTournoi::create(['tournoi_id' => $this->t->id, 'titre' => 'La finale approche', 'sous_titre' => 'Samedi au stade municipal', 'lien' => '/billetterie']);
    DiapoTournoi::create(['tournoi_id' => $this->t->id, 'fixture_id' => $this->prochain->id, 'ordre' => 2]);
    DiapoTournoi::create(['tournoi_id' => $this->t->id, 'titre' => 'Cachée', 'est_actif' => false]);

    $diapos = DiapoTournoi::pourAccueil($this->t);
    expect($diapos->pluck('titre')->all())->toBe(['La finale approche', 'Aigles de Toumodi – Lions de Kokumbo'])
        ->and($diapos->pluck('etiquette')->all())->toBe(['À la une', 'À venir']);

    // Un match retiré de la publication disparaît du carrousel
    $this->prochain->update(['est_publie' => false]);
    expect(DiapoTournoi::pourAccueil($this->t)->pluck('titre')->all())->toBe(['La finale approche']);
});

test('l’administration gère le carrousel des tournois', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Livewire::actingAs($admin)->test(ManageDiaposTournoi::class)->assertOk()
        ->callAction('create', ['tournoi_id' => $this->t->id, 'fixture_id' => $this->joue->id, 'titre' => 'Large victoire des Lions', 'est_actif' => true])
        ->assertHasNoActionErrors();
    expect(DiapoTournoi::where('fixture_id', $this->joue->id)->value('titre'))->toBe('Large victoire des Lions');
});

test('thème de l’édition : cadre autour des écussons, symbole à la place de « VS », éléments de l’accueil', function () {
    // Sans thème : « VS » et écussons simples
    $html = $this->get(route('tournois.show', $this->t))->assertOk()->getContent();
    expect($html)->toContain('>VS</span>')->not->toContain('themes/');

    $theme = ThemeTournoi::create(['nom' => '10e édition', 'cadre_logo' => 'themes/cadre.svg', 'cadre_marge' => 20,
        'symbole_vs' => 'themes/vs.svg', 'element_tournant' => 'themes/rond.svg', 'decor_gauche' => 'themes/traits.png']);
    $this->t->update(['theme_tournoi_id' => $theme->id]);
    ThemeTournoi::oublier();

    $html = $this->get(route('tournois.show', $this->t))->assertOk()->getContent();
    expect($html)->toContain('storage/themes/cadre.svg')->toContain('inset: -20%')
        ->toContain('storage/themes/vs.svg')->toContain('alt="contre"')
        ->toContain('storage/themes/rond.svg')->toContain('animate-[spin_24s_linear_infinite]')
        ->toContain('storage/themes/traits.png');
});

test('l’administration gère les thèmes et les associe à un tournoi', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Livewire::actingAs($admin)->test(ManageThemesTournoi::class)->assertOk()
        ->callAction('create', ['nom' => 'Mondialito 10e édition', 'cadre_marge' => 18])->assertHasNoActionErrors();
    $theme = ThemeTournoi::where('nom', 'Mondialito 10e édition')->firstOrFail();
    $this->t->update(['theme_tournoi_id' => $theme->id]);
    expect($this->t->fresh()->theme->is($theme))->toBeTrue();

    // Supprimer le thème ne casse pas le tournoi
    $theme->delete();
    expect($this->t->fresh()->theme_tournoi_id)->toBeNull();
});
